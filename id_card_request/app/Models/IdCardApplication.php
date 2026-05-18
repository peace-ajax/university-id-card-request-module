<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class IdCardApplication extends Model
{
    protected $table='id_card_applications'; protected $primaryKey='application_id';
    const CREATED_AT='created_at'; const UPDATED_AT='updated_at';
    protected $fillable=['reference_number','matric_number','application_type','status','rejection_reason',
        'reviewed_by','approved_fee','photo_path','photo_size_bytes','photo_mime_type',
        'document_type','document_path','document_size_bytes','document_mime_type',
        'payment_deadline','submitted_at','closed_at','closed_by','cancelled_at'];
    protected $casts=['payment_deadline'=>'datetime','submitted_at'=>'datetime','closed_at'=>'datetime','cancelled_at'=>'datetime'];

    public function student()       { return $this->belongsTo(Student::class,'matric_number','matric_number'); }
    public function reviewer()      { return $this->belongsTo(Staff::class,'reviewed_by','staff_id'); }
    public function closedBy()      { return $this->belongsTo(Staff::class,'closed_by','staff_id'); }
    public function payment()       { return $this->hasOne(Payment::class,'application_id','application_id'); }
    public function pickupSchedule(){ return $this->hasOne(PickupSchedule::class,'application_id','application_id'); }
    public function acknowledgement(){ return $this->hasOne(Acknowledgement::class,'application_id','application_id'); }
    public function auditLogs()     { return $this->hasMany(AuditLog::class,'application_id','application_id'); }
}
