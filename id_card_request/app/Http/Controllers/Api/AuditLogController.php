<?php
// app/Http/Controllers/Api/AuditLogController.php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request) {
        $query = AuditLog::with('application')->orderBy('created_at','desc');
        if ($request->filled('application_id')) $query->where('application_id', $request->application_id);
        if ($request->filled('actor_id'))       $query->where('actor_id', $request->actor_id);
        return response()->json(['success'=>true,'message'=>'Audit logs retrieved.','data'=>$query->paginate(50)]);
    }
}
