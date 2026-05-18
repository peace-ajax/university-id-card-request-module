<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Department extends Model
{
    protected $table='department'; protected $primaryKey='department_id'; public $timestamps=false;
    protected $fillable=['department_name','department_college'];
    public function college()    { return $this->belongsTo(College::class,'department_college','college_id'); }
    public function programmes() { return $this->hasMany(Programme::class,'programme_department','department_id'); }
    public function offices()    { return $this->hasMany(OfficeLocation::class,'department_id','department_id'); }
}
