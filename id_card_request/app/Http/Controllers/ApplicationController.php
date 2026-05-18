<?php

namespace App\Http\Controllers;

use App\Models\Application;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    // GET: /api/applications
    public function index()
    {
        // For now, let's just get all applications. 
        // Later, we will restrict this so students only see their own!
        $applications = Application::all();

        return response()->json([
            'success' => true,
            'message' => 'Applications retrieved successfully',
            'data' => $applications
        ], 200);
    }

    // POST: /api/applications
    public function store(Request $request)
    {
        $validated = $request->validate([
            'reference_number' => 'required|string|unique:id_card_applications',
            'matric_number'    => 'required|string|exists:students,matric_number',
            'application_type' => 'required|in:lost_stolen,damaged',
        ]);

        $application = Application::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Application submitted successfully. Awaiting payment.',
            'data' => $application
        ], 201);
    }

    /**
     * Fetch a single application.
     */
    public function show($id)
    {
        $application = Application::find($id);

        if (!$application) {
            return response()->json(['message' => 'Application not found'], 404);
        }

        return response()->json($application, 200);
    }

    /**
     * Update an application (e.g., changing status).
     */
    public function update(Request $request, $id)
    {
        $application = Application::find($id);

        if (!$application) {
            return response()->json(['message' => 'Application not found'], 404);
        }

        $validated = $request->validate([
            'status' => 'sometimes|in:submitted,rejected,awaiting_payment,paid,ready_for_pickup,acknowledged,closed,cancelled',
            'rejection_reason' => 'nullable|string',
            'reviewed_by' => 'nullable|exists:staff,staff_id'
        ]);

        $application->update($validated);

        return response()->json([
            'message' => 'Application updated successfully',
            'data' => $application
        ], 200);
    }

    /**
     * Delete an application.
     */
    public function destroy($id)
    {
        $application = Application::find($id);

        if (!$application) {
            return response()->json(['message' => 'Application not found'], 404);
        }

        $application->delete();

        return response()->json(['message' => 'Application deleted successfully'], 200);
    }

    // PATCH: /api/applications/{id}/approve
    public function approve(Request $request, $id)
    {
        $application = Application::find($id);

        if (!$application) {
            return response()->json([
                'success' => false,
                'message' => 'Application not found',
                'data' => null
            ], 404);
        }

        // TODO: In the future, we will check if the logged-in user has the "Student Affairs" role here.
        // For now, let's just make sure they are at least a Staff member!
        
        $application->update([
            'status' => 'awaiting_payment',
            'reviewed_by' => $request->user()->reg_number // Logs who approved it
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Application approved successfully. Student can now make payment.',
            'data' => $application
        ], 200);
    }

    public function reject(Request $request, $id)
    {
        // Rejecting MUST require a reason!
        $request->validate([
            'rejection_reason' => 'required|string|min:5'
        ]);

        $application = Application::find($id);

        if (!$application) {
            return response()->json([
                'success' => false,
                'message' => 'Application not found',
                'data' => null
            ], 404);
        }

        $application->update([
            'status' => 'rejected',
            'rejection_reason' => $request->rejection_reason,
            'reviewed_by' => $request->user()->reg_number // Logs who rejected it
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Application has been rejected.',
            'data' => $application
        ], 200);
    }
}
