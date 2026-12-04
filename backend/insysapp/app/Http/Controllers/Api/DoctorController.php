<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Doctor;
use App\Http\Resources\DoctorResource;

class DoctorController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
         $search = trim((string) $request->query('search'),'');

       $doctor = Doctor::query()
        ->when($search !== '', function ($query) use ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('doctor_name', 'like', "%{$search}%")
                  ->orWhere('doctor_email', 'like', "%{$search}%");

                // allow searching by the status labels shown in the table
                $term = strtolower($search);
                if (str_contains('active', $term)) {
                    $q->orWhere('is_active', 'active');
                }
                if (str_contains('inactive', $term)) {
                    $q->orWhere('is_active', '!=', 'active');
                }
            });
        })
        ->latest()
        ->paginate(10)
        ->withQueryString();

        return response()->json($doctor);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
         $validate = $request->validate([
            'doctor_name' => 'required|string|max:255',
            'doctor_email' => 'required|string|email|max:255|',
            'doctor_phone' => 'nullable|string|max:20',
            'branch_id' => 'nullable|exists:branches,id',
            'created_by' => 'nullable|integer',
            'is_active' => 'required|string|max:10',
            
        ]);

        $doctor = Doctor::create($validate);
        return new DoctorResource($doctor);
    }

    /**
     * Display the specified resource.
     */
    public function show(Doctor $doctor)
    {
        return new DoctorResource($doctor);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Doctor $doctor)
    {
         $validate = $request->validate([
            'doctor_name' => 'required|string|max:255',
            'doctor_email' => 'required|string|email|max:255|unique:doctors,doctor_email,' . $doctor->id,
            'doctor_phone' => 'nullable|string|max:20',
            'branch_id' => 'nullable|exists:branches,id',
            'is_active' => 'required|string|max:10',
            'created_by' => 'nullable|integer',

        ]);

        $doctor->update($validate);
        return new DoctorResource($doctor);

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Doctor $doctor)
    {
        //
    }
}
