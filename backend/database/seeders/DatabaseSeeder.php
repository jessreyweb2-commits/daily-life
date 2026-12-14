<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed local development data.
     *
     * The administrator account is only created when ADMIN_EMAIL and
     * ADMIN_PASSWORD are configured. No credentials are committed.
     */
    public function run(): void
    {
        $email = config('planner.admin.email');
        $password = config('planner.admin.password');

        if (! $email || ! $password) {
            $this->command?->warn('Skipping admin seed: set ADMIN_EMAIL and ADMIN_PASSWORD first.');

            return;
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => config('planner.admin.name'),
                'password' => $password,
                'role' => Role::Admin,
                'email_verified_at' => now(),
            ],
        );
    }
}
