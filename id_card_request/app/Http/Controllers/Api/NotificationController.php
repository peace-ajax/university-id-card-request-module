<?php
// app/Http/Controllers/Api/NotificationController.php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\PortalNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    // GET /api/notifications?recipient_id=1
    public function index(Request $request) {
        $recipientId = $request->query('recipient_id');
        if (!$recipientId) return response()->json(['success'=>false,'message'=>'recipient_id query param is required.'],400);
        $notifs = PortalNotification::where('receipent_id', $recipientId)->orderBy('created_at','desc')->get();
        return response()->json(['success'=>true,'message'=>'Notifications retrieved.','data'=>$notifs]);
    }
    // PATCH /api/notifications/{id}/read
    public function markRead($id) {
        $n = PortalNotification::find($id);
        if (!$n) return response()->json(['success'=>false,'message'=>"Notification $id not found."],404);
        $n->update(['status'=>'sent','sent_at'=>now()]);
        return response()->json(['success'=>true,'message'=>'Notification marked as read.']);
    }
}
