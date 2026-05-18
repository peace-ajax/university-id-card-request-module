<?php
// Note: named PortalNotification to avoid conflict with Laravel's built-in Notification class
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PortalNotification extends Model
{
    protected $table='notifications'; protected $primaryKey='notification_id';
    const CREATED_AT='created_at'; const UPDATED_AT=null;
    protected $fillable=['application_id','receipent_id','template_id','event_type','channel','subject','body','status','sent_at'];
    protected $casts=['sent_at'=>'datetime','created_at'=>'datetime'];
    public function recipient()    { return $this->belongsTo(User::class,'receipent_id','reg_number'); }
    public function application()  { return $this->belongsTo(IdCardApplication::class,'application_id','application_id'); }
    public function template()     { return $this->belongsTo(NotificationTemplate::class,'template_id','template_id'); }
}
