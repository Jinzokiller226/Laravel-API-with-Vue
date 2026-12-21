<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Patient;
use App\Models\Branch;
use App\Models\Doctor;


class Appointment extends Model
{
    protected $fillable = [
        'branch_id',
        'patient_id',
        'doctor_id',
        'patient_name',
        'appointment_number',
        'appointment_date',
        'start_time',
        'end_time',
        'appointment_type',
        'appointment_status',
        'status',
        'notes',
        'is_active',
        'created_by',
    ];
   public function patient(): BelongsTo
{
    return $this->belongsTo(Patient::class);
}

public function doctor(): BelongsTo
{
    return $this->belongsTo(Doctor::class);
}
}
