<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
          return
        [
            'id' => $this->id,
            'patient_name' => $this->patient_name,
            'patient_address' => $this->patient_address,
            'patient_email' => $this->patient_email,
            'patient_contact' => $this->patient_contact,
            'branch_id' => $this->branch_id,
            'is_active' => $this->is_active,
            'created_by' => $this->created_by,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
