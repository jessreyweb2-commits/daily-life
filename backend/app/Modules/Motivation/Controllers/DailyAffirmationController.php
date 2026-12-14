<?php

namespace App\Modules\Motivation\Controllers;

use App\Models\User;
use App\Modules\Motivation\Models\DailyAffirmation;
use App\Modules\Motivation\Requests\UpdateDailyAffirmationRequest;
use App\Modules\Motivation\Resources\DailyAffirmationResource;
use App\Modules\Motivation\Services\DailyAffirmationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class DailyAffirmationController
{
    public function __construct(private readonly DailyAffirmationService $affirmations) {}

    public function today(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('create', DailyAffirmation::class);

        return DailyAffirmationResource::make($this->affirmations->forToday($user))
            ->response()
            ->setStatusCode(200);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'favorites' => ['nullable', 'boolean'],
        ]);

        /** @var User $user */
        $user = $request->user();

        Gate::authorize('viewAny', DailyAffirmation::class);

        return DailyAffirmationResource::collection(
            $this->affirmations->history($user, (bool) ($validated['favorites'] ?? false)),
        );
    }

    public function update(
        UpdateDailyAffirmationRequest $request,
        DailyAffirmation $dailyAffirmation,
    ): DailyAffirmationResource {
        Gate::authorize('update', $dailyAffirmation);

        return DailyAffirmationResource::make(
            $this->affirmations->update($dailyAffirmation, $request->validated()),
        );
    }
}
