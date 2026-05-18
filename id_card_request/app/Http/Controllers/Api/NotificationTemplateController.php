<?php
// app/Http/Controllers/Api/NotificationTemplateController.php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\NotificationTemplate;
use Illuminate\Http\Request;

class NotificationTemplateController extends Controller
{
    public function index() {
        return response()->json(['success'=>true,'message'=>'Templates retrieved.','data'=>NotificationTemplate::all()]);
    }
    public function update(Request $request, $id) {
        $t = NotificationTemplate::find($id);
        if (!$t) return response()->json(['success'=>false,'message'=>"Template $id not found."],404);
        $request->validate(['subject_template'=>'required|string','body_template'=>'required|string','updated_by'=>'nullable|integer|exists:staff,staff_id']);
        $t->update($request->only(['subject_template','body_template','updated_by']));
        return response()->json(['success'=>true,'message'=>'Template updated.']);
    }
}
