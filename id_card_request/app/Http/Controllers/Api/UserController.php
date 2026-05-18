<?php
// app/Http/Controllers/Api/UserController.php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        return response()->json(['success'=>true,'message'=>'Users retrieved.','data'=>User::with('roles.role')->orderBy('last_name')->get()]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'first_name'      => 'required|string|max:255',
            'last_name'       => 'required|string|max:255',
            'gender'          => 'required|in:Male,Female',
            'email'           => 'required|email|unique:users,email',
            'entry_year'      => 'required|digits:4|integer',
            'photo_path'      => 'required|string',
            'password'        => 'required|string|min:8',
            'current_post_id' => 'nullable|integer|exists:posts,post_id',
        ]);

        $user = User::create([
            'first_name'      => $request->first_name,
            'last_name'       => $request->last_name,
            'gender'          => $request->gender,
            'email'           => $request->email,
            'entry_year'      => $request->entry_year,
            'photo_path'      => $request->photo_path,
            'password'        => Hash::make($request->password),
            'current_post_id' => $request->current_post_id,
        ]);

        return response()->json(['success'=>true,'message'=>'User created.','data'=>['reg_number'=>$user->reg_number]], 201);
    }

    public function show($id)
    {
        $user = User::with('roles.role')->find($id);
        if (!$user) return response()->json(['success'=>false,'message'=>"User $id not found."],404);
        return response()->json(['success'=>true,'message'=>'User retrieved.','data'=>$user]);
    }

    public function update(Request $request, $id)
    {
        $user = User::find($id);
        if (!$user) return response()->json(['success'=>false,'message'=>"User $id not found."],404);

        $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name'  => 'required|string|max:255',
            'gender'     => 'required|in:Male,Female',
            'email'      => "required|email|unique:users,email,$id,reg_number",
            'entry_year' => 'required|digits:4|integer',
            'photo_path' => 'required|string',
        ]);

        $user->update($request->only(['first_name','last_name','gender','email','entry_year','photo_path','current_post_id']));
        return response()->json(['success'=>true,'message'=>'User updated.']);
    }

    public function destroy($id)
    {
        $user = User::find($id);
        if (!$user) return response()->json(['success'=>false,'message'=>"User $id not found."],404);
        $user->delete();
        return response()->json(['success'=>true,'message'=>'User deleted.']);
    }
}
