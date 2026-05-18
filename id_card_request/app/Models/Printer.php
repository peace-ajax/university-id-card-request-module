<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Printer extends Model
{
    protected $table='printers'; protected $primaryKey='printer_id';
    const CREATED_AT='created_at'; const UPDATED_AT=null;
    protected $fillable=['printer_name','ip_address','is_approved','location','is_active','added_by'];
    public function addedBy() { return $this->belongsTo(Staff::class,'added_by','staff_id'); }
}
