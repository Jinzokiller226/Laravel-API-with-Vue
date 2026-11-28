<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use Illuminate\Http\Request;
use App\Http\Resources\BranchResource;

class BranchController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
       $search = trim((string) $request->query('search'),'');

       $branch = Branch::query()
        ->when($search !== '', function ($query) use ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('branch_name', 'like', "%{$search}%")
                  ->orWhere('branch_desc', 'like', "%{$search}%");

                // allow searching by the status labels shown in the table
                $term = strtolower($search);
                if (str_contains('active', $term)) {
                    $q->orWhere('role_data', 'active');
                }
                if (str_contains('inactive', $term)) {
                    $q->orWhere('role_data', '!=', 'active');
                }
            });
        })
        ->latest()
        ->paginate(10)
        ->withQueryString();

        return response()->json($branch);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
     $validate = $request->validate([
            'branch_name' => 'required|string|max:255',
            'branch_desc' => 'nullable|string',
            'is_active' => 'nullable|string',
            'created_by' => 'nullable|integer',
        ]);

        $branch = Branch::create($validate);

        return new BranchResource($branch);
    }

    /**
     * Display the specified resource.
     */
    public function show(Branch $branch)
    {
         return new BranchResource($branch);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Branch $branch)
    {
         $validate = $request->validate([
            
            'branch_name' => 'required|string|max:255',
            'branch_description' => 'nullable|string',
            'is_active' => 'nullable|string',
            'created_by' => 'nullable|integer',
        ]);

        $branch->update($validate);
        return new BranchResource($branch);

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
