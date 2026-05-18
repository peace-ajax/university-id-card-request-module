<?php
// app/Http/Controllers/Api/SystemSettingController.php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use Illuminate\Http\Request;

class SystemSettingController extends Controller
{
    public function index() {
        return response()->json(['success'=>true,'message'=>'Settings retrieved.','data'=>SystemSetting::all()]);
    }
    public function update(Request $request, $key) {
        $setting = SystemSetting::where('setting_key', $key)->first();
        if (!$setting) return response()->json(['success'=>false,'message'=>"Setting '$key' not found."],404);
        $request->validate(['setting_value'=>'required|string']);
        $setting->update(['setting_value'=>$request->setting_value,'updated_by'=>$request->updated_by]);
        return response()->json(['success'=>true,'message'=>'Setting updated.','data'=>$setting]);
    }
}
