<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class NotificationTemplate extends Model
{
    protected $table='notification_templates'; protected $primaryKey='template_id'; public $timestamps=false;
    protected $fillable=['event_type','subject_template','body_template','updated_by'];
    protected $casts=['updated_at'=>'datetime'];
    public function updatedBy() { return $this->belongsTo(Staff::class,'updated_by','staff_id'); }
}
