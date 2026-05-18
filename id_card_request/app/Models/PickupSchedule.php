<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PickupSchedule extends Model
{
    protected $table='pickup_schedules'; protected $primaryKey='schedule_id'; public $timestamps=false;
    protected $fillable=['application_id','pickup_date','time_window_start','time_window_end','pickup_location','collection_instructions','set_by'];
    public function application() { return $this->belongsTo(IdCardApplication::class,'application_id','application_id'); }
    public function office()      { return $this->belongsTo(OfficeLocation::class,'pickup_location','office_id'); }
    public function setBy()       { return $this->belongsTo(Staff::class,'set_by','staff_id'); }
}
