<?php
// app/Http/Controllers/Api/AcknowledgementController.php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Acknowledgement;
use App\Models\IdCardApplication;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AcknowledgementController extends Controller
{
    // POST /api/acknowledgements
    public function store(Request $request)
    {
        $request->validate([
            'application_id' => 'required|integer|exists:id_card_applications,application_id',
            'matric_number'  => 'required|string|exists:students,matric_number',
            'method'         => 'required|in:portal,counter',
            'logged_by'      => 'nullable|integer|exists:staff,staff_id',
        ]);

        $app = IdCardApplication::find($request->application_id);
        if ($app->status !== 'ready_for_pickup') {
            return response()->json(['success'=>false,'message'=>"Application must be 'ready_for_pickup' to acknowledge. Current: {$app->status}."],400);
        }

        $ack = Acknowledgement::create([
            'application_id' => $request->application_id,
            'matric_number'  => $request->matric_number,
            'method'         => $request->method,
            'logged_by'      => $request->logged_by,
        ]);

        $prevStatus = $app->status;
        $app->update(['status' => 'acknowledged']);

        AuditLog::create([
            'application_id'  => $app->application_id,
            'actor_id'        => $request->logged_by,
            'action'          => 'card_acknowledged',
            'previous_status' => $prevStatus,
            'new_status'      => 'acknowledged',
            'notes'           => "Method: {$request->method}",
            'ip_address'      => $request->ip(),
        ]);

        return response()->json(['success'=>true,'message'=>'Acknowledgement logged. Status updated to acknowledged.','data'=>[
            'acknowledgement_id' => $ack->acknowledgement_id,
            'new_status'         => 'acknowledged',
        ]], 201);
    }
}
