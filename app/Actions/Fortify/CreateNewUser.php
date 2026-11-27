<?php

namespace App\Actions\Fortify;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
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
            'password' => $this->passwordRules(),
        ])->validate();

        return DB::transaction(function () use ($input): User {
            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
            ]);

            $baseUsername = Str::slug(Str::before($input['email'], '@'), '-', 'en');
            $baseUsername = $baseUsername ?: 'user'.Str::lower(Str::random(6));
            $username = $baseUsername;
            $suffix = 1;

            while (Profile::where('username', $username)->exists()) {
                $username = $baseUsername.$suffix++;
            }

            $user->profile()->create([
                'username' => $username,
                'display_name' => $input['name'],
            ]);

            return $user;
        });
    }
}
