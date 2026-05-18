<?php
// app/Http/Controllers/Api/CollegeController.php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\College;
use Illuminate\Http\Request;

class CollegeController extends Controller
{
    public function index()
    {
        return response()->json(['success'=>true,'message'=>'Colleges retrieved.','data'=>College::all()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'college_name' => 'required|string|max:255|unique:college,college_name',
        ]);
        $record = College::create($data);
        return response()->json([
            'success' => true,
            'message' => 'College created.',
            'data' => [
                'college_id' => $record->college_id,
                'department_id' => $record->department_id 
            ]
        ], 201);
    }

    public function show($id)
    {
        $record = College::find($id);
        if (!$record) return response()->json(['success'=>false,'message'=>"College $id not found."],404);
        return response()->json(['success'=>true,'message'=>'College retrieved.','data'=>$record]);
    }

    public function update(Request $request, $id)
    {
        $record = College::find($id);
        if (!$record) return response()->json(['success'=>false,'message'=>"College $id not found."],404);
        $data = $request->validate(['college_name'=>'required|string|max:255']);
        $record->update($data);
        return response()->json(['success'=>true,'message'=>'College updated.']);
    }

    public function destroy($id)
    {
        $record = College::find($id);
        if (!$record) return response()->json(['success'=>false,'message'=>"College $id not found."],404);
        $record->delete();
        return response()->json(['success'=>true,'message'=>'College deleted.']);
    }
}
