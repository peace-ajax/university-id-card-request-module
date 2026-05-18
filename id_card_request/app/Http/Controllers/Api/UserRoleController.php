<?php
// app/Http/Controllers/Api/UserRoleController.php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\UserRole;
use Illuminate\Http\Request;

class UserRoleController extends Controller
{
    public function store(Request $request) {
        $request->validate(['reg_number'=>'required|integer|exists:users,reg_number','role_id'=>'required|integer|exists:roles,role_id','assigned_by'=>'nullable|string|exists:staff,staff_id']);
        $ur = UserRole::create($request->only(['reg_number','role_id','assigned_by']));
        return response()->json(['success'=>true,'message'=>'Role assigned to user.','data'=>['user_role_id'=>$ur->user_role_id]],201);
    }
    public function destroy($id) {
        $ur = UserRole::find($id);
        if (!$ur) return response()->json(['success'=>false,'message'=>"User role $id not found."],404);
        $ur->delete();
        return response()->json(['success'=>true,'message'=>'Role revoked from user.']);
    }
}
