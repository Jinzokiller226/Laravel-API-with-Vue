<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Branch;

class Patient extends Model
{
     protected $table = 'patient_info';
    protected $fillable = [
        'patient_name',
        'patient_address',
        'patient_email',
        'patient_contact',
        'branch_id',
        'is_active',
        'created_by',
    ];

     public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
    
}
