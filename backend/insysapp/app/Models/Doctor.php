<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Branch;


class Doctor extends Model
{
    protected $fillable = [
        'doctor_name',
        'doctor_email',
        'doctor_phone',
        'branch_id',
        'is_active',
        'created_by',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
    
}
