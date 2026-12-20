<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Http\Resources\UserResource;
use  App\Http\Controllers\Api\UserAccessController ;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Mail\WelcomeEmail;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
    //      $search = trim((string) $request->query('search'),'');

    //    $user = User::query()
    //     ->when($search !== '', function ($query) use ($search) {
    //         $query->where(function ($q) use ($search) {
    //             $q->where('name', 'like', "%{$search}%")
    //               ->orWhere('email', 'like', "%{$search}%");

    //             // allow searching by the status labels shown in the table
    //             $term = strtolower($search);
    //             if (str_contains('active', $term)) {
    //                 $q->orWhere('is_active', 'active');
    //             }
    //             if (str_contains('inactive', $term)) {
    //                 $q->orWhere('is_active', '!=', 'active');
    //             }
    //         });
    //     })
    //     ->latest()
    //     ->paginate(10)
    //     ->withQueryString();
        // $user = User::with(['roles','branches'])->latest()->get();
        // return UserResource::collection($user);

         $search = trim((string) $request->query('search', ''));

    $users = User::with(['role', 'branch'])
        ->when($search !== '', function ($query) use ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        })
        ->latest()
        ->get();

    return UserResource::collection($users);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $tempPassword = str()->random(12); // Generate a random password
            $validate = $request->validate([
                'name'       => 'required|string|max:255',
                'email'      => 'required|email|unique:users',
                
               
            ]);

            $validate['password'] = Hash::make($tempPassword);
            $validate['is_active'] = 1;
            $validate['role_id'] = $request['role_id'];
            $validate['branch_id'] = $request['branch_id'];


            $user = User::create($validate);
            $role = !empty($validate['role_id'])
            ? Role::findById($validate['role_id'])
            : Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
            
            $user->assignRole($role);

             
            Mail::to($user->email)->queue(new WelcomeEmail($user, $tempPassword));
        return new UserResource($user);
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user)
    {
         return new UserResource($user);
        // return new UserResource($user->load(['role', 'branch']));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
         $validate = $request->validate([
            
            'name' => 'required|string|max:255',
            'email' => 'nullable|string',
            'is_active'  => 'nullable|string',
            'role_id'    => 'nullable|int',
            'branch_id'  => 'nullable|int',
        ]);

        $user = User::findOrFail($id);
        $user->update($validate);
        return new UserResource($user);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
