<?php
// app/Http/Controllers/Api/OfficeLocationController.php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\OfficeLocation;
use Illuminate\Http\Request;

class OfficeLocationController extends Controller
{
    public function index() {
        return response()->json(['success'=>true,'message'=>'Offices retrieved.','data'=>OfficeLocation::with('department')->get()]);
    }
    public function store(Request $request) {
        $request->validate(['office_name'=>'required|string','department_id'=>'required|integer|exists:department,department_id','office_number'=>'nullable|string','description'=>'nullable|string']);
        $o = OfficeLocation::create($request->only(['office_name','department_id','office_number','description']));
        return response()->json(['success'=>true,'message'=>'Office created.','data'=>['office_id'=>$o->office_id]],201);
    }
    public function show($id) {
        $o = OfficeLocation::with('department')->find($id);
        if (!$o) return response()->json(['success'=>false,'message'=>"Office $id not found."],404);
        return response()->json(['success'=>true,'message'=>'Office retrieved.','data'=>$o]);
    }
    public function update(Request $request, $id) {
        $o = OfficeLocation::find($id);
        if (!$o) return response()->json(['success'=>false,'message'=>"Office $id not found."],404);
        $request->validate(['office_name'=>'required|string']);
        $o->update($request->only(['office_name','department_id','office_number','description']));
        return response()->json(['success'=>true,'message'=>'Office updated.']);
    }
    public function destroy($id) {
        $o = OfficeLocation::find($id);
        if (!$o) return response()->json(['success'=>false,'message'=>"Office $id not found."],404);
        $o->delete();
        return response()->json(['success'=>true,'message'=>'Office deleted.']);
    }
}
