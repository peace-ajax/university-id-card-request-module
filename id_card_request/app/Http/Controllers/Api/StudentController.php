<?php
// app/Http/Controllers/Api/StudentController.php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function index()
    {
        $students = Student::with(['user','programme.department'])->get();
        return response()->json(['success'=>true,'message'=>'Students retrieved.','data'=>$students]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'reg_number'       => 'required|integer|exists:users,reg_number',
            'matric_number'    => 'required|string|unique:students,matric_number',
            'programme'        => 'nullable|integer|exists:programme,programme_id',
            'affiliation_type' => 'nullable|in:regular,representative_council',
        ]);

        $student = Student::create([
            'reg_number'       => $request->reg_number,
            'matric_number'    => $request->matric_number,
            'programme'        => $request->programme,
            'affiliation_type' => $request->affiliation_type ?? 'regular',
        ]);

        return response()->json(['success'=>true,'message'=>'Student enrolled.','data'=>['matric_number'=>$student->matric_number]], 201);
    }

    public function show($matric)
    {
        $student = Student::with(['user','programme.department.college'])->where('matric_number', $matric)->first();
        if (!$student) return response()->json(['success'=>false,'message'=>"Student $matric not found."],404);
        return response()->json(['success'=>true,'message'=>'Student retrieved.','data'=>$student]);
    }

    public function destroy($matric)
    {
        $student = Student::where('matric_number', $matric)->first();
        if (!$student) return response()->json(['success'=>false,'message'=>"Student $matric not found."],404);
        $student->delete();
        return response()->json(['success'=>true,'message'=>'Student record deleted.']);
    }
}
