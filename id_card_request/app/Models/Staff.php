<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Staff extends Model
{
    protected $table='staff'; protected $primaryKey='staff_id';public $incrementing = false;
    protected $keyType = 'string'; public $timestamps=false;
    protected $fillable=['staff_id','reg_number','employment_department','office_location'];
    public function user()       { return $this->belongsTo(User::class,'reg_number','reg_number'); }
    public function department() { return $this->belongsTo(Department::class,'employment_department','department_id'); }
    public function office()     { return $this->belongsTo(OfficeLocation::class,'office_location','office_id'); }
}
