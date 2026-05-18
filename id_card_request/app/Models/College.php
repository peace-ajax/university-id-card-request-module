<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class College extends Model
{
    protected $table='college'; protected $primaryKey='college_id'; public $timestamps=false;
    protected $fillable=['college_name'];
    public function departments() { return $this->hasMany(Department::class,'department_college','college_id'); }
}
