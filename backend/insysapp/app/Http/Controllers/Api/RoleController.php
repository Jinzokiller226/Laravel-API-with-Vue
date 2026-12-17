<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
// use App\Models\Roles;
use Illuminate\Http\Request;
use App\Http\Resources\RoleResource;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Validation\Rule;


class RoleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
     private const GUARD = 'sanctum';
    public function index(Request $request)

    {   
        $search = trim((string) $request->query('search'),'');

       $role = Role::query()
        ->when($search !== '', function ($query) use ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
                //   ->orWhere('role_description', 'like', "%{$search}%");

                // allow searching by the status labels shown in the table
                // $term = strtolower($search);
                // if (str_contains('active', $term)) {
                //     $q->orWhere('role_data', 'active');
                // }
                // if (str_contains('inactive', $term)) {
                //     $q->orWhere('role_data', '!=', 'active');
                // }
            });
        })
        ->latest()
        ->paginate(10)
        ->withQueryString();

        return response()->json($role);

        // return RoleResource::collection(Roles::all());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // $validate = $request->validate([
        //     'role_name' => 'required|string|max:255',
        //     // 'guard_name' => 'nullable|string',
        //     // 'role_data' => 'nullable|string',
        //     // 'created_by' => 'nullable|int',
        // ]);

        // $role = Roles::create($validate);
        // $permission = Permission::create(['name' => $validate]); //Create List on Roles 
        // return new RoleResource($role);
        
         $validated = $request->validate([
        'name' => [
            'required',
            'string',
            'max:255',
            Rule::unique('roles', 'name')->where('guard_name', self::GUARD),
        ],
        'permissions' => ['nullable', 'array'],
        'permissions.*' => [
            'string',
            Rule::exists('permissions', 'name')->where('guard_name', self::GUARD),
        ],
    ]);

    $role = Role::create([
        'name' => $validated['name'],
        'guard_name' => self::GUARD,
    ]);

    if (!empty($validated['permissions'])) {
        $role->syncPermissions($validated['permissions']);
    }

    return response()->json([
        'message' => 'Role created successfully',
        'role' => $role->load('permissions'),
    ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Roles $role)
    {
        return new RoleResource($role);

    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Roles $role)
    {
        $validate = $request->validate([
            
            'role_name' => 'required|string|max:255',
            'role_description' => 'nullable|string',
            // 'role_data' => 'nullable|string',
            // 'created_by' => 'nullable|int',
        ]);

        $role->update($validate);
        return new RoleResource($role);


    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Roles $role)
    {
        $role->delete();
        return response()->json(null, 204);

    }
}
