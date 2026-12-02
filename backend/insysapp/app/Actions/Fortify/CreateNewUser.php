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
        ])->validate();
        $password = str()->random(12); // Generate a random password
      
         $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($password), // Use the generated password
            'is_active' => $input['is_active'] ?? 1, // Default to active if not provided
            'role_id' => $input['role_id'] ?? null, // Default to null if not provided
            'branch_id' => $input['branch_id'] ?? null, // Default to null if not provided
            

        ]);

          Mail::to($user->email)->queue(new WelcomeEmail($user, $password)); // Send the welcome email with the password

         
         
         return $user;


    }
}
