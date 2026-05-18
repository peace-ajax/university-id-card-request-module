<?php
// app/Http/Controllers/Api/PostController.php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function index() {
        return response()->json(['success'=>true,'message'=>'Posts retrieved.','data'=>Post::with('department')->get()]);
    }
    public function store(Request $request) {
        $request->validate(['post_title'=>'required|string','unit_name'=>'required|string','department_id'=>'required|integer|exists:department,department_id','description'=>'nullable|string']);
        $p = Post::create($request->only(['post_title','unit_name','department_id','description']));
        return response()->json(['success'=>true,'message'=>'Post created.','data'=>['post_id'=>$p->post_id]],201);
    }
    public function show($id) {
        $p = Post::with('department')->find($id);
        if (!$p) return response()->json(['success'=>false,'message'=>"Post $id not found."],404);
        return response()->json(['success'=>true,'message'=>'Post retrieved.','data'=>$p]);
    }
    public function update(Request $request, $id) {
        $p = Post::find($id);
        if (!$p) return response()->json(['success'=>false,'message'=>"Post $id not found."],404);
        $p->update($request->only(['post_title','unit_name','department_id','description','is_active']));
        return response()->json(['success'=>true,'message'=>'Post updated.']);
    }
    public function destroy($id) {
        $p = Post::find($id);
        if (!$p) return response()->json(['success'=>false,'message'=>"Post $id not found."],404);
        $p->delete();
        return response()->json(['success'=>true,'message'=>'Post deleted.']);
    }
}
