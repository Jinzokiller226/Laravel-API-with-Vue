<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AppointmentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
       return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'doctor_id' => $this->doctor_id,
            'doctor_name'  => $this->doctor?->doctor_name,
            'patient_id' => $this->patient_id,
            'patient_name' => $this->patient?->patient_name,
            'appointment_number' => $this->appointment_number,
            'appointment_date' => $this->appointment_date,
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'appointment_type' => $this->appointment_type,
            'status' => $this->status,
            'notes' => $this->notes,
            'created_by' => $this->created_by,
            
        ];
    }
}
