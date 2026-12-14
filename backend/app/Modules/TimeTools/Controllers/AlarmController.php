<?php

namespace App\Modules\TimeTools\Controllers;

use App\Models\User;
use App\Modules\TimeTools\Models\Alarm;
use App\Modules\TimeTools\Requests\StoreAlarmRequest;
use App\Modules\TimeTools\Requests\UpdateAlarmRequest;
use App\Modules\TimeTools\Resources\AlarmResource;
use App\Modules\TimeTools\Services\AlarmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class AlarmController
{
    public function __construct(private readonly AlarmService $alarms) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('viewAny', Alarm::class);

        return AlarmResource::collection($this->alarms->listForUser($user));
    }

    public function store(StoreAlarmRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('create', Alarm::class);

        return AlarmResource::make($this->alarms->create($user, $request->validated()))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateAlarmRequest $request, Alarm $alarm): AlarmResource
    {
        Gate::authorize('update', $alarm);

        return AlarmResource::make($this->alarms->update($alarm, $request->validated()));
    }

    public function destroy(Alarm $alarm): Response
    {
        Gate::authorize('delete', $alarm);

        $this->alarms->delete($alarm);

        return response()->noContent();
    }
}
