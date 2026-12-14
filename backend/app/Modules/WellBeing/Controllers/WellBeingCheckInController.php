<?php

namespace App\Modules\WellBeing\Controllers;

use App\Models\User;
use App\Modules\WellBeing\Models\WellBeingCheckIn;
use App\Modules\WellBeing\Requests\StoreCheckInRequest;
use App\Modules\WellBeing\Requests\UpdateCheckInRequest;
use App\Modules\WellBeing\Resources\WellBeingCheckInResource;
use App\Modules\WellBeing\Services\WellBeingCheckInService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class WellBeingCheckInController
{
    public function __construct(private readonly WellBeingCheckInService $checkIns) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('viewAny', WellBeingCheckIn::class);

        $timezone = $user->timezone ?? config('app.timezone');
        $now = now($timezone);

        return WellBeingCheckInResource::collection($this->checkIns->listForUser($user))
            ->additional([
                'meta' => [
                    'timezone' => $timezone,
                    'today' => $now->toDateString(),
                    'today_weekday' => strtolower($now->format('D')),
                    'current_time' => $now->format('H:i'),
                ],
            ]);
    }

    public function store(StoreCheckInRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('create', WellBeingCheckIn::class);

        return WellBeingCheckInResource::make($this->checkIns->create($user, $request->validated()))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        UpdateCheckInRequest $request,
        WellBeingCheckIn $wellBeingCheckIn,
    ): WellBeingCheckInResource {
        Gate::authorize('update', $wellBeingCheckIn);

        return WellBeingCheckInResource::make(
            $this->checkIns->update($wellBeingCheckIn, $request->validated()),
        );
    }

    public function destroy(WellBeingCheckIn $wellBeingCheckIn): Response
    {
        Gate::authorize('delete', $wellBeingCheckIn);

        $this->checkIns->delete($wellBeingCheckIn);

        return response()->noContent();
    }
}
