<?php
// app/Http/Controllers/Api/ApplicationController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\IdCardApplication;
use App\Models\PickupSchedule;
use App\Models\AuditLog;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Carbon\Carbon;

class ApplicationController extends Controller
{
    // ── GET /api/applications ─────────────────────────────────────
    public function index(Request $request)
    {
        $query = IdCardApplication::with([
            'student.user',
            'reviewer',
            'payment',
            'pickupSchedule.office',
        ]);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('type')) {
            $query->where('application_type', $request->type);
        }
        if ($request->filled('matric')) {
            $query->where('matric_number', $request->matric);
        }

        $applications = $query->orderBy('created_at', 'desc')->get();

        return response()->json([
            'success' => true,
            'message' => 'Applications retrieved successfully.',
            'data'    => $applications,
        ]);
    }

    // ── POST /api/applications ────────────────────────────────────
    public function store(Request $request)
    {
        $request->validate([
            'matric_number'    => 'required|string|exists:students,matric_number',
            'application_type' => 'required|in:lost_stolen,damaged',
            'photo_path'       => 'required|string',
            'photo_size_bytes' => 'nullable|integer',
            'photo_mime_type'  => 'nullable|string',
            'document_type'    => 'nullable|string',
            'document_path'    => 'nullable|string',
            'document_size_bytes' => 'nullable|integer',
            'document_mime_type'  => 'nullable|string',
        ]);

        // Block duplicate active applications (FR-1.7)
        $active = IdCardApplication::where('matric_number', $request->matric_number)
            ->whereNotIn('status', ['closed', 'cancelled', 'rejected'])
            ->exists();

        if ($active) {
            return response()->json([
                'success' => false,
                'message' => 'You already have an active application. You cannot submit another until it is closed, cancelled, or rejected.',
            ], 400);
        }

        $app = IdCardApplication::create([
            'reference_number'    => 'APP-' . strtoupper(Str::random(8)),
            'matric_number'       => $request->matric_number,
            'application_type'    => $request->application_type,
            'status'              => 'submitted',
            'photo_path'          => $request->photo_path,
            'photo_size_bytes'    => $request->photo_size_bytes,
            'photo_mime_type'     => $request->photo_mime_type,
            'document_type'       => $request->document_type,
            'document_path'       => $request->document_path,
            'document_size_bytes' => $request->document_size_bytes,
            'document_mime_type'  => $request->document_mime_type,
            'submitted_at'        => now(),
        ]);

        AuditLog::create([
            'application_id' => $app->application_id,
            'action'         => 'application_submitted',
            'new_status'     => 'submitted',
            'ip_address'     => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Application submitted successfully.',
            'data'    => [
                'application_id'   => $app->application_id,
                'reference_number' => $app->reference_number,
                'status'           => $app->status,
            ],
        ], 201);
    }

    // ── POST /api/applications/upload-photo ───────────────────────
    public function uploadPhoto(Request $request)
    {
        if ($request->has('image_data')) {
            $imageData = $request->input('image_data');
    
            // Parse the base64 string
            if (preg_match('/^data:image\/(\w+);base64,/', $imageData, $type)) {
                $data = substr($imageData, strpos($imageData, ',') + 1);
                $extension = strtolower($type[1]); // png, jpg, etc.
                $data = base64_decode($data);
    
                if ($data === false) {
                    return response()->json(['success' => false, 'message' => 'base64_decode failed'], 400);
                }
    
                $filename = 'photo_' . time() . '_' . uniqid() . '.' . $extension;
                $directory = public_path('uploads/photos/users');
    
                // Ensure directory exists
                if (!file_exists($directory)) {
                    mkdir($directory, 0777, true);
                }
    
                file_put_contents($directory . '/' . $filename, $data);
    
                return response()->json([
                    'success' => true,
                    'data' => '/uploads/photos/users/' . $filename
                ]);
            }
        }
    
        return response()->json(['success' => false, 'message' => 'No valid image data received.'], 422);
    }

    // ── GET /api/applications/{id} ────────────────────────────────
    public function show($id)
    {
        $app = IdCardApplication::with([
            'student.user',
            'student.programme',
            'reviewer.user',
            'payment',
            'pickupSchedule.office',
            'acknowledgement',
        ])->find($id);

        if (!$app) {
            return response()->json(['success' => false, 'message' => "Application ID $id not found."], 404);
        }

        return response()->json(['success' => true, 'message' => 'Application retrieved.', 'data' => $app]);
    }

    // ── DELETE /api/applications/{id} ─────────────────────────────
    public function destroy($id)
    {
        $app = IdCardApplication::find($id);
        if (!$app) {
            return response()->json(['success' => false, 'message' => "Application ID $id not found."], 404);
        }
        $app->delete();
        return response()->json(['success' => true, 'message' => 'Application deleted.']);
    }

    // ── PATCH /api/applications/{id}/approve ─────────────────────
    public function approve(Request $request, $id)
    {
        $request->validate([
            'reviewed_by'  => 'required|string|exists:staff,staff_id',
            'approved_fee' => 'required|numeric|min:0',
        ]);

        $app = IdCardApplication::find($id);
        if (!$app) return response()->json(['success' => false, 'message' => "Application $id not found."], 404);

        if ($app->status !== 'submitted') {
            return response()->json([
                'success' => false,
                'message' => "Only 'submitted' applications can be approved. Current status: {$app->status}.",
            ], 400);
        }

        $deadlineDays = (int) (SystemSetting::where('setting_key', 'payment_deadline_days')->value('setting_value') ?? 7);
        $prevStatus   = $app->status;

        $app->update([
            'status'           => 'awaiting_payment',
            'reviewed_by'      => $request->reviewed_by,
            'approved_fee'     => $request->approved_fee,
            'payment_deadline' => Carbon::now()->addDays($deadlineDays),
        ]);

        AuditLog::create([
            'application_id'  => $app->application_id,
            'actor_id'        => $request->reviewed_by,
            'action'          => 'application_approved',
            'previous_status' => $prevStatus,
            'new_status'      => 'awaiting_payment',
            'ip_address'      => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Application approved. Status set to awaiting_payment.',
            'data'    => [
                'application_id'   => $app->application_id,
                'approved_fee'     => $request->approved_fee,
                'payment_deadline' => "$deadlineDays days from now",
                'new_status'       => 'awaiting_payment',
            ],
        ]);
    }

    // ── PATCH /api/applications/{id}/reject ──────────────────────
    public function reject(Request $request, $id)
    {
        $request->validate([
            'reviewed_by'      => 'required|string|exists:staff,staff_id',
            'rejection_reason' => 'required|string',
        ]);

        $app = IdCardApplication::find($id);
        if (!$app) return response()->json(['success' => false, 'message' => "Application $id not found."], 404);

        if ($app->status !== 'submitted') {
            return response()->json([
                'success' => false,
                'message' => "Only 'submitted' applications can be rejected. Current status: {$app->status}.",
            ], 400);
        }

        $prevStatus = $app->status;
        $app->update([
            'status'           => 'rejected',
            'reviewed_by'      => $request->reviewed_by,
            'rejection_reason' => $request->rejection_reason,
        ]);

        AuditLog::create([
            'application_id'  => $app->application_id,
            'actor_id'        => $request->reviewed_by,
            'action'          => 'application_rejected',
            'previous_status' => $prevStatus,
            'new_status'      => 'rejected',
            'notes'           => $request->rejection_reason,
            'ip_address'      => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Application rejected.',
            'data'    => ['application_id' => $app->application_id, 'new_status' => 'rejected'],
        ]);
    }

    // ── PATCH /api/applications/{id}/cancel ──────────────────────
    public function cancel(Request $request, $id)
    {
        $app = IdCardApplication::find($id);
        if (!$app) return response()->json(['success' => false, 'message' => "Application $id not found."], 404);

        $allowed = ['submitted', 'awaiting_payment'];
        if (!in_array($app->status, $allowed)) {
            return response()->json([
                'success' => false,
                'message' => "Application cannot be cancelled at this stage. Current status: {$app->status}.",
            ], 400);
        }

        $prevStatus = $app->status;
        $app->update(['status' => 'cancelled', 'cancelled_at' => now()]);

        AuditLog::create([
            'application_id'  => $app->application_id,
            'action'          => 'application_cancelled',
            'previous_status' => $prevStatus,
            'new_status'      => 'cancelled',
            'ip_address'      => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Application cancelled.',
            'data'    => ['application_id' => $app->application_id, 'new_status' => 'cancelled'],
        ]);
    }

    // ── PATCH /api/applications/{id}/ready-for-pickup ────────────
    public function readyForPickup(Request $request, $id)
    {
        $request->validate([
            'set_by'            => 'required|string|exists:staff,staff_id',
            'pickup_date'       => 'required|date',
            'time_window_start' => 'required|date_format:H:i:s',
            'time_window_end'   => 'required|date_format:H:i:s',
            'pickup_location'   => 'required|integer|exists:office_location,office_id',
            'collection_instructions' => 'nullable|string',
        ]);

        $app = IdCardApplication::find($id);
        if (!$app) return response()->json(['success' => false, 'message' => "Application $id not found."], 404);

        if ($app->status !== 'paid') {
            return response()->json([
                'success' => false,
                'message' => "Application must be 'paid' before marking as ready for pickup. Current status: {$app->status}.",
            ], 400);
        }

        $prevStatus = $app->status;
        $app->update(['status' => 'ready_for_pickup']);

        $schedule = PickupSchedule::create([
            'application_id'          => $app->application_id,
            'pickup_date'             => $request->pickup_date,
            'time_window_start'       => $request->time_window_start,
            'time_window_end'         => $request->time_window_end,
            'pickup_location'         => $request->pickup_location,
            'collection_instructions' => $request->collection_instructions,
            'set_by'                  => $request->set_by,
        ]);

        AuditLog::create([
            'application_id'  => $app->application_id,
            'actor_id'        => $request->set_by,
            'action'          => 'ready_for_pickup_set',
            'previous_status' => $prevStatus,
            'new_status'      => 'ready_for_pickup',
            'ip_address'      => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Application marked as ready for pickup. Pickup schedule created.',
            'data'    => [
                'application_id' => $app->application_id,
                'schedule_id'    => $schedule->schedule_id,
                'new_status'     => 'ready_for_pickup',
                'pickup_date'    => $request->pickup_date,
            ],
        ]);
    }

    // ── PATCH /api/applications/{id}/close ───────────────────────
    public function close(Request $request, $id)
    {
        $request->validate([
            'closed_by' => 'required|string|exists:staff,staff_id',
        ]);

        $app = IdCardApplication::find($id);
        if (!$app) return response()->json(['success' => false, 'message' => "Application $id not found."], 404);

        if ($app->status !== 'acknowledged') {
            return response()->json([
                'success' => false,
                'message' => "Application must be 'acknowledged' before closing. Current status: {$app->status}.",
            ], 400);
        }

        $prevStatus = $app->status;
        $app->update([
            'status'    => 'closed',
            'closed_by' => $request->closed_by,
            'closed_at' => now(),
        ]);

        AuditLog::create([
            'application_id'  => $app->application_id,
            'actor_id'        => $request->closed_by,
            'action'          => 'application_closed',
            'previous_status' => $prevStatus,
            'new_status'      => 'closed',
            'ip_address'      => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Application closed successfully.',
            'data'    => ['application_id' => $app->application_id, 'new_status' => 'closed'],
        ]);
    }
}
