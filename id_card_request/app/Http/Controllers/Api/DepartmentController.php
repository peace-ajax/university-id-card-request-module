<?php
// app/Http/Controllers/Api/DepartmentController.php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function index()
    {
        return response()->json(['success'=>true,'message'=>'Departments retrieved.','data'=>Department::with('college')->get()]);
    }
    public function store(Request $request)
    {
        $request->validate(['department_name'=>'required|string','department_college'=>'required|integer|exists:college,college_id']);
        $d = Department::create($request->only(['department_name','department_college']));
        return response()->json(['success'=>true,'message'=>'Department created.','data'=>['department_id'=>$d->department_id]],201);
    }
    public function show($id)
    {
        $d = Department::with('college')->find($id);
        if (!$d) return response()->json(['success'=>false,'message'=>"Department $id not found."],404);
        return response()->json(['success'=>true,'message'=>'Department retrieved.','data'=>$d]);
    }
    public function update(Request $request, $id)
    {
        $d = Department::find($id);
        if (!$d) return response()->json(['success'=>false,'message'=>"Department $id not found."],404);
        $request->validate(['department_name'=>'required|string']);
        $d->update($request->only(['department_name','department_college']));
        return response()->json(['success'=>true,'message'=>'Department updated.']);
    }
    public function destroy($id)
    {
        $d = Department::find($id);
        if (!$d) return response()->json(['success'=>false,'message'=>"Department $id not found."],404);
        $d->delete();
        return response()->json(['success'=>true,'message'=>'Department deleted.']);
    }
}
