<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SystemSetting extends Model
{
    protected $table='system_settings'; protected $primaryKey='setting_id'; public $timestamps=false;
    protected $fillable=['setting_key','setting_value','description','updated_by'];
    protected $casts=['updated_at'=>'datetime'];
    public function updatedBy() { return $this->belongsTo(Staff::class,'updated_by','staff_id'); }
}
