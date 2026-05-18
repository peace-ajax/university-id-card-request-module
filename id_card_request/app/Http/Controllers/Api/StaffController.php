<?php
// app/Http/Controllers/Api/StaffController.php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Staff;
use Illuminate\Http\Request;

class StaffController extends Controller
{
    public function index()
    {
        return response()->json(['success'=>true,'message'=>'Staff retrieved.','data'=>Staff::with(['user','department','office'])->get()]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'reg_number'            => 'required|integer|exists:users,reg_number',
            'employment_department' => 'required|integer|exists:department,department_id',
            'office_location'       => 'required|integer|exists:office_location,office_id',
        ]);

        $staff = Staff::create($request->only(['reg_number','employment_department','office_location']));
        return response()->json(['success'=>true,'message'=>'Staff member added.','data'=>['staff_id'=>$staff->staff_id]], 201);
    }

    public function show($id)
    {
        $staff = Staff::with(['user','department','office'])->find($id);
        if (!$staff) return response()->json(['success'=>false,'message'=>"Staff ID $id not found."],404);
        return response()->json(['success'=>true,'message'=>'Staff retrieved.','data'=>$staff]);
    }

    public function update(Request $request, $id)
    {
        $staff = Staff::find($id);
        if (!$staff) return response()->json(['success'=>false,'message'=>"Staff ID $id not found."],404);

        $request->validate([
            'employment_department' => 'required|integer|exists:department,department_id',
            'office_location'       => 'required|integer|exists:office_location,office_id',
        ]);

        $staff->update($request->only(['employment_department','office_location']));
        return response()->json(['success'=>true,'message'=>'Staff updated.']);
    }

    public function destroy($id)
    {
        $staff = Staff::find($id);
        if (!$staff) return response()->json(['success'=>false,'message'=>"Staff ID $id not found."],404);
        $staff->delete();
        return response()->json(['success'=>true,'message'=>'Staff deleted.']);
    }
}
