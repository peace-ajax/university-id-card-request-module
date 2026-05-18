<?php
// app/Http/Controllers/Api/ProgrammeController.php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Programme;
use Illuminate\Http\Request;

class ProgrammeController extends Controller
{
    public function index()
    {
        return response()->json(['success'=>true,'message'=>'Programmes retrieved.','data'=>Programme::with('department')->get()]);
    }
    public function store(Request $request)
    {
        $request->validate(['programme_name'=>'required|string','programme_department'=>'required|integer|exists:department,department_id']);
        $p = Programme::create($request->only(['programme_name','programme_department']));
        return response()->json(['success'=>true,'message'=>'Programme created.','data'=>['programme_id'=>$p->programme_id]],201);
    }
    public function show($id)
    {
        $p = Programme::with('department')->find($id);
        if (!$p) return response()->json(['success'=>false,'message'=>"Programme $id not found."],404);
        return response()->json(['success'=>true,'message'=>'Programme retrieved.','data'=>$p]);
    }
    public function update(Request $request, $id)
    {
        $p = Programme::find($id);
        if (!$p) return response()->json(['success'=>false,'message'=>"Programme $id not found."],404);
        $request->validate(['programme_name'=>'required|string']);
        $p->update($request->only(['programme_name','programme_department']));
        return response()->json(['success'=>true,'message'=>'Programme updated.']);
    }
    public function destroy($id)
    {
        $p = Programme::find($id);
        if (!$p) return response()->json(['success'=>false,'message'=>"Programme $id not found."],404);
        $p->delete();
        return response()->json(['success'=>true,'message'=>'Programme deleted.']);
    }
}
