<?php
// app/Http/Controllers/Api/PrinterController.php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Printer;
use Illuminate\Http\Request;

class PrinterController extends Controller
{
    public function index() {
        return response()->json(['success'=>true,'message'=>'Printers retrieved.','data'=>Printer::with('addedBy.user')->get()]);
    }
    public function store(Request $request) {
        $request->validate(['printer_name'=>'required|string','added_by'=>'required|integer|exists:staff,staff_id','ip_address'=>'nullable|string','location'=>'nullable|string']);
        $p = Printer::create($request->only(['printer_name','ip_address','location','added_by']));
        return response()->json(['success'=>true,'message'=>'Printer added.','data'=>['printer_id'=>$p->printer_id]],201);
    }
    public function show($id) {
        $p = Printer::find($id);
        if (!$p) return response()->json(['success'=>false,'message'=>"Printer $id not found."],404);
        return response()->json(['success'=>true,'message'=>'Printer retrieved.','data'=>$p]);
    }
    public function update(Request $request, $id) {
        $p = Printer::find($id);
        if (!$p) return response()->json(['success'=>false,'message'=>"Printer $id not found."],404);
        $request->validate(['is_approved'=>'nullable|boolean','is_active'=>'nullable|boolean']);
        $p->update($request->only(['is_approved','is_active']));
        return response()->json(['success'=>true,'message'=>'Printer updated.']);
    }
    public function destroy($id) {
        $p = Printer::find($id);
        if (!$p) return response()->json(['success'=>false,'message'=>"Printer $id not found."],404);
        $p->delete();
        return response()->json(['success'=>true,'message'=>'Printer deleted.']);
    }
}
