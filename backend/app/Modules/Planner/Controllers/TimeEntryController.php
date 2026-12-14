<?php

namespace App\Modules\Planner\Controllers;

use App\Models\User;
use App\Modules\Planner\Models\TimeEntry;
use App\Modules\Planner\Requests\StoreTimeEntryRequest;
use App\Modules\Planner\Requests\UpdateTimeEntryRequest;
use App\Modules\Planner\Resources\TimeEntryResource;
use App\Modules\Planner\Services\TimeEntryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class TimeEntryController
{
    public function __construct(private readonly TimeEntryService $entries) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        /** @var User $user */
        $user = $request->user();

        Gate::authorize('viewAny', TimeEntry::class);

        $date = $this->entries->resolveDate($user, $validated['date'] ?? null);
        $items = $this->entries->listForDate($user, $date);

        return TimeEntryResource::collection($items)->additional([
            'meta' => [
                'date' => $date,
                'total_minutes' => $items->sum('minutes'),
            ],
        ]);
    }

    public function store(StoreTimeEntryRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('create', TimeEntry::class);

        return TimeEntryResource::make($this->entries->create($user, $request->validated()))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateTimeEntryRequest $request, TimeEntry $timeEntry): TimeEntryResource
    {
        Gate::authorize('update', $timeEntry);

        return TimeEntryResource::make($this->entries->update($timeEntry, $request->validated()));
    }

    public function destroy(TimeEntry $timeEntry): Response
    {
        Gate::authorize('delete', $timeEntry);

        $this->entries->delete($timeEntry);

        return response()->noContent();
    }
}
