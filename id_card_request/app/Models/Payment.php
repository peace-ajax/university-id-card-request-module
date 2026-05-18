<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Payment extends Model
{
    protected $table='payments'; protected $primaryKey='payment_id';
    const CREATED_AT='created_at'; const UPDATED_AT='updated_at';
    protected $fillable=['application_id','gateway_transaction_id','fee_amount','payment_status','payment_method','receipt_number','paid_at'];
    protected $casts=['paid_at'=>'datetime','fee_amount'=>'decimal:2'];
    public function application() { return $this->belongsTo(IdCardApplication::class,'application_id','application_id'); }
}
