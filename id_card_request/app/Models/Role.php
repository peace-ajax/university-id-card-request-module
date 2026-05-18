<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Role extends Model
{
    protected $table='roles'; protected $primaryKey='role_id'; public $timestamps=false;
    protected $fillable=['role_name','description','category','is_active'];
    public function permissions() { return $this->hasMany(RolePermission::class,'role_id','role_id'); }
}
