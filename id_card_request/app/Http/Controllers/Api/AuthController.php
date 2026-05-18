<?php
// app/Http/Controllers/Api/AuthController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Student;
use App\Models\Staff;
use App\Models\Role;
use App\Models\UserRole;

class AuthController extends Controller
{
    // ── POST /api/auth/login ──────────────────────────────────────
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email or password.',
            ], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        // Load roles so the frontend knows what permissions the user has
        $user->load('roles.role', 'staff');

        return response()->json([
            'success' => true,
            'message' => 'Login successful.',
            'data'    => [
                'token' => $token,
                'user'  => $user,
            ],
        ]);
    }

    // ── POST /api/auth/logout ─────────────────────────────────────
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }

    // ── GET /api/auth/me ──────────────────────────────────────────
    public function me(Request $request)
    {
        $user = $request->user()->load(['roles.role', 'staff', 'student.programmeData']);

        return response()->json([
            'success' => true,
            'message' => 'Authenticated user retrieved.',
            'data'    => $user,
        ]);
    }

    // ── POST /api/register/student ────────────────────────────────
    public function registerStudent(Request $request)
    {
        $request->validate([
            'first_name'       => 'required|string|max:255',
            'last_name'        => 'required|string|max:255',
            'gender'           => 'required|in:Male,Female',
            'email'            => 'required|email|unique:users,email',
            'password'         => 'required|string|min:8',
            'entry_year'       => 'required|digits:4|integer',
            'photo_path'       => 'required|string',
            'matric_number'    => 'required|string|unique:students,matric_number',
            'programme'        => 'nullable|integer|exists:programme,programme_id',
            'affiliation_type' => 'nullable|in:regular,representative_council',
        ]);

        $result = DB::transaction(function () use ($request) {

            // Step 1 — create the base user account
            $user = User::create([
                'first_name' => $request->first_name,
                'last_name'  => $request->last_name,
                'gender'     => $request->gender,
                'email'      => $request->email,
                'password'   => Hash::make($request->password),
                'entry_year' => $request->entry_year,
                'photo_path' => $request->photo_path,
            ]);

            // Step 2 — enrol as a student
            $student = Student::create([
                'reg_number'       => $user->reg_number,
                'matric_number'    => $request->matric_number,
                'programme'        => $request->programme,
                'affiliation_type' => $request->affiliation_type ?? 'regular',
            ]);

            // Step 3 — assign Student role automatically
            $role = Role::where('role_name', 'Student')->first();
            if ($role) {
                UserRole::create([
                    'reg_number' => $user->reg_number,
                    'role_id'    => $role->role_id,
                    'is_active'  => 1,
                ]);
            }

            return [
                'reg_number'    => $user->reg_number,
                'matric_number' => $student->matric_number,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Student registered successfully.',
            'data'    => $result,
        ], 201);
    }

    // ── POST /api/register/staff ──────────────────────────────────
    public function registerStaff(Request $request)
    {
        $request->validate([
            'first_name'            => 'required|string|max:255',
            'last_name'             => 'required|string|max:255',
            'gender'                => 'required|in:Male,Female',
            'email'                 => 'required|email|unique:users,email',
            'password'              => 'required|string|min:8',
            'entry_year'            => 'required|digits:4|integer',
            'photo_path'            => 'required|string',
            'staff_id'              => 'required|string|unique:staff,staff_id',
            'employment_department' => 'required|integer|exists:department,department_id',
            'office_location'       => 'required|integer|exists:office_location,office_id',
            'role_name'             => 'required|string|exists:roles,role_name',
            'current_post_id'       => 'nullable|integer|exists:posts,post_id',
        ]);

        $result = DB::transaction(function () use ($request) {

            // Step 1 — create the base user account
            $user = User::create([
                'first_name'      => $request->first_name,
                'last_name'       => $request->last_name,
                'gender'          => $request->gender,
                'email'           => $request->email,
                'password'        => Hash::make($request->password),
                'entry_year'      => $request->entry_year,
                'photo_path'      => $request->photo_path,
                'current_post_id' => $request->current_post_id,
            ]);

            // Step 2 — add to staff table
            $staff = Staff::create([
                'reg_number'            => $user->reg_number,
                'staff_id'              => $request->staff_id,
                'employment_department' => $request->employment_department,
                'office_location'       => $request->office_location,
            ]);

            // Step 3 — assign the correct staff role
            $role = Role::where('role_name', $request->role_name)->first();
            if ($role) {
                UserRole::create([
                    'reg_number' => $user->reg_number,
                    'role_id'    => $role->role_id,
                    'is_active'  => 1,
                ]);
            }

            return [
                'reg_number' => $user->reg_number,
                'staff_id'   => $staff->staff_id,
                'role'       => $request->role_name,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Staff member registered successfully.',
            'data'    => $result,
        ], 201);
    }
}