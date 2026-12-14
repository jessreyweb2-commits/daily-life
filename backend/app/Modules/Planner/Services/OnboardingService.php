<?php

namespace App\Modules\Planner\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class OnboardingService
{
    /**
     * Complete onboarding for the authenticated user.
     *
     * The operation is idempotent: a user who already completed onboarding
     * keeps their existing name, timezone and completion timestamp.
     *
     * @param  array{name: string, timezone: string}  $data
     */
    public function complete(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            /** @var User $fresh */
            $fresh = User::query()->lockForUpdate()->findOrFail($user->getKey());

            if ($fresh->hasCompletedOnboarding()) {
                return $fresh;
            }

            $fresh->forceFill([
                'name' => $data['name'],
                'timezone' => $data['timezone'],
                'onboarding_completed_at' => now(),
            ])->save();

            return $fresh->refresh();
        });
    }
}
