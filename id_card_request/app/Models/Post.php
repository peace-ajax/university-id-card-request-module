<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Post extends Model
{
    protected $table='posts'; protected $primaryKey='post_id';
    const CREATED_AT='created_at'; const UPDATED_AT=null;
    protected $fillable=['post_title','unit_name','department_id','description','is_active'];
    public function department() { return $this->belongsTo(Department::class,'department_id','department_id'); }
}
