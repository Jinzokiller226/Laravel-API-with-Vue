<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use Illuminate\Http\Request;
use App\Http\Resources\PatientResource;
class PatientInfoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
         $search = trim((string) $request->query('search'),'');
        $patient = Patient::query()
       
        ->when($search !== '', function ($query) use ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('patient_name', 'like', "%{$search}%")
                  ->orWhere('patient_email', 'like', "%{$search}%");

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
        return response()->json($patient);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
         $validate = $request->validate([
            'patient_name' => 'required|string|max:255',
            'patient_address' => 'required|string|max:255',
            'patient_contact' => 'required|string|max:255',
            'patient_email' => 'required|string|email|max:255|',
            'branch_id' => 'nullable|exists:branches,id',
            'created_by' => 'nullable|integer',
            'is_active' => 'required|string|max:10',
            
        ]);

        $patient = Patient::create($validate);
        return new Patient($patient);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Patient $patient)
    {
         return new PatientResource($patient);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Patient $patient)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Patient $patient)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Patient $patient)
    {
        //
    }
}
