<?php

namespace App\Modules\TimeTools\Controllers;

use App\Models\User;
use App\Modules\TimeTools\Models\ScheduledEvent;
use App\Modules\TimeTools\Requests\StoreScheduledEventRequest;
use App\Modules\TimeTools\Requests\UpdateScheduledEventRequest;
use App\Modules\TimeTools\Resources\ScheduledEventResource;
use App\Modules\TimeTools\Services\ScheduledEventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class SchedulerController
{
    public function __construct(private readonly ScheduledEventService $events) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        /** @var User $user */
        $user = $request->user();

        Gate::authorize('viewAny', ScheduledEvent::class);

        return ScheduledEventResource::collection(
            $this->events->listForUser(
                $user,
                $validated['date'] ?? null,
                $validated['from'] ?? null,
                $validated['to'] ?? null,
            ),
        );
    }

    public function store(StoreScheduledEventRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('create', ScheduledEvent::class);

        return ScheduledEventResource::make($this->events->create($user, $request->validated()))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateScheduledEventRequest $request, ScheduledEvent $scheduledEvent): ScheduledEventResource
    {
        Gate::authorize('update', $scheduledEvent);

        return ScheduledEventResource::make(
            $this->events->update($scheduledEvent, $request->validated()),
        );
    }

    public function destroy(ScheduledEvent $scheduledEvent): Response
    {
        Gate::authorize('delete', $scheduledEvent);

        $this->events->delete($scheduledEvent);

        return response()->noContent();
    }
}
