<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Appointment;
use App\Http\Resources\AppointmentResource;

class AppointmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

    $appointments = Appointment::with(['patient', 'doctor'])
        ->when($search !== '', function ($query) use ($search) {
            $query->where(function ($q) use ($search) {
                $like = "%{$search}%";

                $q->whereHas('patient', fn ($p) => $p->where('patient_name', 'like', $like))
                  ->orWhereHas('doctor', fn ($d) => $d->where('doctor_name', 'like', $like))
                  ->orWhere('appointment_number', 'like', $like)
                  ->orWhere('appointment_date', 'like', $like);

                $term = str_replace(' ', '_', strtolower($search));
                $statuses = array_filter(
                    ['scheduled', 'confirmed', 'completed', 'cancelled', 'no_show'],
                    fn ($s) => str_contains($s, $term)
                );

                if ($statuses) {
                    $q->orWhereIn('status', $statuses);
                }
            });
        })
        ->latest()
        ->paginate(10)
        ->withQueryString();

    return AppointmentResource::collection($appointments);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
          $validate = $request->validate([
            
            'branch_id' => 'nullable|integer',
            'patient_id' => 'nullable|integer',
            'doctor_id' => 'nullable|integer',
            'appointment_number' => 'required|string|max:255',
            'appointment_date' => 'required|string|max:255',
            'start_time' => 'required|string|max:255',
            'end_time' => 'required|string|max:255',
            'appointment_type' =>  'required|string|max:255',
            'status' =>  'required|string|max:255',
            'notes' =>  'required|string|max:255',
            'created_by' => 'nullable|integer',
            
        ]);

        $appointment = Appointment::create($validate);
        return new AppointmentResource($appointment);
    }

    /**
     * Display the specified resource.
     */
    public function show(Appointment $appointment )
    {
      
         return new AppointmentResource($appointment);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
