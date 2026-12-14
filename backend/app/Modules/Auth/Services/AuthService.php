<?php

namespace App\Modules\Auth\Services;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class AuthService
{
    /**
     * @param  array{name: string, email: string, password: string}  $data
     */
    public function register(array $data): User
    {
        return User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => Role::User,
        ]);
    }

    public function attempt(string $email, string $password, bool $remember = false): ?User
    {
        if (! Auth::guard('web')->attempt(['email' => $email, 'password' => $password], $remember)) {
            return null;
        }

        /** @var User $user */
        $user = Auth::guard('web')->user();

        return $user;
    }
}
