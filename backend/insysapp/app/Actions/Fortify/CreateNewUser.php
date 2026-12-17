<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Illuminate\Support\Facades\Mail;
use App\Mail\WelcomeEmail;
use Spatie\Permission\Models\Role;
use  App\Http\Controllers\Api\UserAccessController ;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
         Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'role_id' => ['nullable', 'exists:roles,id'],
            'branch_id' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
        ])->validate();

        $password = str()->random(12);

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($password),
            'is_active' => $input['is_active'] ?? 1,
            'role_id' => $input['role_id'] ?? null,
            'branch_id' => $input['branch_id'] ?? null,
        ]);

        // Assign role by role_id if provided, otherwise default to 'Admin'
        $role = !empty($input['role_id'])
            ? Role::findById($input['role_id'])
            : Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);

        $user->assignRole($role);

        Mail::to($user->email)->queue(new WelcomeEmail($user, $password));

        return $user;


    }
}
