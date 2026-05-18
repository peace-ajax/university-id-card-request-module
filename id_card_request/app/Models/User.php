<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory;
    protected $table='users'; protected $primaryKey='reg_number'; public $timestamps=false;
    protected $fillable=['first_name','last_name','gender','email','entry_year','photo_path','password','current_post_id'];
    protected $hidden=['password'];
    public function roles()       { return $this->hasMany(UserRole::class,'reg_number','reg_number'); }
    public function student()     { return $this->hasMany(Student::class,'reg_number','reg_number'); }
    public function staff()       { return $this->hasOne(Staff::class,'reg_number','reg_number'); }
    public function currentPost() { return $this->belongsTo(Post::class,'current_post_id','post_id'); }
}
