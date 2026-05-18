<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Acknowledgement extends Model
{
    protected $table='acknowledgements'; protected $primaryKey='acknowledgement_id'; public $timestamps=false;
    protected $fillable=['application_id','matric_number','method','logged_by'];
    protected $casts=['acknowledged_at'=>'datetime'];
    public function application() { return $this->belongsTo(IdCardApplication::class,'application_id','application_id'); }
    public function loggedBy()    { return $this->belongsTo(Staff::class,'logged_by','staff_id'); }
}
