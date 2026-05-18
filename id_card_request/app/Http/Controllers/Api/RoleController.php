<?php
// app/Http/Controllers/Api/RoleController.php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function index() {
        return response()->json(['success'=>true,'message'=>'Roles retrieved.','data'=>Role::with('permissions')->get()]);
    }
    public function store(Request $request) {
        $request->validate(['role_name'=>'required|string|unique:roles,role_name','category'=>'required|in:Student,Staff,System','description'=>'nullable|string']);
        $r = Role::create($request->only(['role_name','category','description']));
        return response()->json(['success'=>true,'message'=>'Role created.','data'=>['role_id'=>$r->role_id]],201);
    }
    public function show($id) {
        $r = Role::with('permissions')->find($id);
        if (!$r) return response()->json(['success'=>false,'message'=>"Role $id not found."],404);
        return response()->json(['success'=>true,'message'=>'Role retrieved.','data'=>$r]);
    }
    public function destroy($id) {
        $r = Role::find($id);
        if (!$r) return response()->json(['success'=>false,'message'=>"Role $id not found."],404);
        $r->delete();
        return response()->json(['success'=>true,'message'=>'Role deleted.']);
    }
}
