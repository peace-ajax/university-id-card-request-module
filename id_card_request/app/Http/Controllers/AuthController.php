<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Student;
use App\Models\Staff;
use Illuminate\Http\Request;
use Illuminate\Support\Str; //This is module for generating and manipulating strings

class AuthController extends Controller
{
    public function login(Request $request)
    {
        //1. Validate the input is present
        $request->validate([
            'identifier' => 'required|string'
        ]);

        $identifier = strtoupper($request->identifier);
        $user = null;
        $role = null;

        //2. Pattern Matching to determine the user type (student or staff)
        if(Str::startsWith($identifier, 'ST')){

            $staff = Staff::where('staff_id', $identifier)->first();
            if($staff){
                //Find the User record in the staff table
                $user = User::find($staff->reg_number);
                $role = 'staff';
            }

        }
        //Otherwise, assume it's a student
        else{
            $student = Student::where('matric_number', $identifier)->first();
            if($student){
                //Find the User record in the students table
                $user = User::find($student->reg_number);
                $role = 'student';
            }
        }

        //3. Handle invalid identifier
        if(!$user){
            return response()->json([
                'success' => false,
                'message' => 'Invalid identifier or user not found',
                'data' => null
            ], 404); //404 Not Found
        }

        //4. Generate Security Token (API Key)
        $token = $user->createToken('auth_token')->plainTextToken;

        //5. Return the token in the response
        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'data' => [
                'token' => $token,
            ]
        ], 200); //200 OK
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully',
            'data' => null
        ], 200); //200 OK
    }
}
