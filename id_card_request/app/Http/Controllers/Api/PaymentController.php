<?php
// app/Http/Controllers/Api/PaymentController.php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\IdCardApplication;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    // GET /api/payments?application_id=1
    public function show(Request $request)
    {
        $appId = $request->query('application_id');
        if (!$appId) return response()->json(['success'=>false,'message'=>'application_id query param is required.'],400);

        $payment = Payment::where('application_id', $appId)->first();
        if (!$payment) return response()->json(['success'=>false,'message'=>"No payment found for application ID $appId."],404);

        return response()->json(['success'=>true,'message'=>'Payment retrieved.','data'=>$payment]);
    }

    // POST /api/payments
    public function store(Request $request)
    {
        $request->validate([
            'application_id'         => 'required|integer|exists:id_card_applications,application_id',
            'fee_amount'             => 'required|numeric|min:0',
            'payment_method'         => 'required|string',
            'gateway_transaction_id' => 'nullable|string',
        ]);

        $app = IdCardApplication::find($request->application_id);
        if ($app->status !== 'awaiting_payment') {
            return response()->json(['success'=>false,'message'=>"Payment can only be made when status is 'awaiting_payment'. Current: {$app->status}."],400);
        }

        $payment = Payment::create([
            'application_id'         => $request->application_id,
            'gateway_transaction_id' => $request->gateway_transaction_id,
            'fee_amount'             => $request->fee_amount,
            'payment_status'         => 'paid',
            'payment_method'         => $request->payment_method,
            'receipt_number'         => 'RCP-' . strtoupper(Str::random(8)),
            'paid_at'                => now(),
        ]);

        $prevStatus = $app->status;
        $app->update(['status' => 'paid']);

        AuditLog::create([
            'application_id'  => $app->application_id,
            'action'          => 'payment_recorded',
            'previous_status' => $prevStatus,
            'new_status'      => 'paid',
            'notes'           => "Receipt: {$payment->receipt_number}",
            'ip_address'      => $request->ip(),
        ]);

        return response()->json(['success'=>true,'message'=>'Payment recorded. Application status updated to paid.','data'=>[
            'payment_id'     => $payment->payment_id,
            'receipt_number' => $payment->receipt_number,
            'new_status'     => 'paid',
        ]], 201);
    }
}
