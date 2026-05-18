<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Programme extends Model
{
    protected $table='programme'; protected $primaryKey='programme_id'; public $timestamps=false;
    protected $fillable=['programme_name','programme_department'];
    public function department() { return $this->belongsTo(Department::class,'programme_department','department_id'); }
}
