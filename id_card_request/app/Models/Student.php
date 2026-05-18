<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Student extends Model
{
    protected $table='students'; protected $primaryKey='matric_number'; public $timestamps=false;
    protected $keyType='string'; public $incrementing=false;
    protected $fillable=['matric_number','reg_number','programme','affiliation_type'];
    public function user()         { return $this->belongsTo(User::class,'reg_number','reg_number'); }
    public function programmeData()    { return $this->belongsTo(Programme::class,'programme','programme_id'); }
    public function applications() { return $this->hasMany(IdCardApplication::class,'matric_number','matric_number'); }
}
