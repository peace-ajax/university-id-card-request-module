<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class UserRole extends Model
{
    protected $table='user_roles'; protected $primaryKey='user_role_id'; public $timestamps=false;
    protected $fillable=['reg_number','role_id','assigned_by','is_active'];
    public function user() { return $this->belongsTo(User::class,'reg_number','reg_number'); }
    public function role() { return $this->belongsTo(Role::class,'role_id','role_id'); }
}
