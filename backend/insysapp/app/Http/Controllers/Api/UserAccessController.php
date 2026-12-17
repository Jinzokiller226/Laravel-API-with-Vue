<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserAccessController extends Controller
{
    public function grantAccess(Request $request, User $user)
    {
        $request->validate([
            'role' => 'nullable|string|exists:roles,name',
            'permission' => 'nullable|string|exists:permissions,name',
        ]);

        // Option A: Assign a role (adds to existing roles)
        if ($request->filled('Admin')) {
            $user->assignRole($request->role);
        }



        return response()->json([
            'message' => 'Access granted successfully.',
            'roles' => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name'),
        ]);
    }
}
