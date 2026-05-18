<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AuditLog extends Model
{
    protected $table='audit_logs'; protected $primaryKey='log_id'; public $timestamps=false;
    protected $fillable=['application_id','actor_id','action','previous_status','new_status','notes','ip_address'];
    protected $casts=['created_at'=>'datetime'];
    public function application() { return $this->belongsTo(IdCardApplication::class,'application_id','application_id'); }
    public function actor()       { return $this->belongsTo(Staff::class,'actor_id','staff_id'); }
}
