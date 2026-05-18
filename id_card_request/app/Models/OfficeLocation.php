<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class OfficeLocation extends Model
{
    protected $table='office_location'; protected $primaryKey='office_id'; public $timestamps=false;
    protected $fillable=['department_id','office_name','office_number','description'];
    public function department() { return $this->belongsTo(Department::class,'department_id','department_id'); }
}
