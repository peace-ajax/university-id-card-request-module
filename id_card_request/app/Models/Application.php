<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Application extends Model
{
    // Point to your exact table name
    protected $table = 'id_card_applications';

    // Tell Laravel your primary key is not 'id'
    protected $primaryKey = 'application_id';

    // Allow these fields to be inserted/updated
    protected $fillable = [
        'reference_number',
        'matric_number',
        'application_type',
        'status',
        'rejection_reason',
        'reviewed_by',
    ];
}
