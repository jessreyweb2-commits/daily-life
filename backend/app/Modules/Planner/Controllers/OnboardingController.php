<?php

namespace App\Modules\Planner\Controllers;

use App\Models\User;
use App\Modules\Auth\Resources\UserResource;
use App\Modules\Planner\Requests\CompleteOnboardingRequest;
use App\Modules\Planner\Services\OnboardingService;

class OnboardingController
{
    public function __construct(private readonly OnboardingService $onboarding) {}

    public function complete(CompleteOnboardingRequest $request): UserResource
    {
        /** @var User $user */
        $user = $request->user();

        return UserResource::make(
            $this->onboarding->complete($user, $request->validated()),
        );
    }
}
