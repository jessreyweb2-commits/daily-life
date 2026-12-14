<?php

namespace App\Modules\WellBeing\Controllers;

use App\Models\User;
use App\Modules\WellBeing\Models\MoodEntry;
use App\Modules\WellBeing\Requests\StoreMoodEntryRequest;
use App\Modules\WellBeing\Requests\UpdateMoodEntryRequest;
use App\Modules\WellBeing\Requests\UpdateMoodNotesRequest;
use App\Modules\WellBeing\Resources\MoodEntryResource;
use App\Modules\WellBeing\Services\MoodEntryService;
use App\Modules\WellBeing\Support\WellBeingOptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class MoodEntryController
{
    public function __construct(private readonly MoodEntryService $moods) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('viewAny', MoodEntry::class);

        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'month' => ['nullable', 'date_format:Y-m'],
            'mood' => ['nullable', 'string', Rule::in(WellBeingOptions::MOODS)],
            'with_notes' => ['nullable', 'boolean'],
        ]);

        $result = $this->moods->listForUser($user, $validated);

        return MoodEntryResource::collection($result['entries'])->additional([
            'meta' => $result['meta'],
        ]);
    }

    public function store(StoreMoodEntryRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('create', MoodEntry::class);

        return MoodEntryResource::make($this->moods->create($user, $request->validated()))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateMoodEntryRequest $request, MoodEntry $moodEntry): MoodEntryResource
    {
        Gate::authorize('update', $moodEntry);

        return MoodEntryResource::make($this->moods->update($moodEntry, $request->validated()));
    }

    public function updateNotes(UpdateMoodNotesRequest $request, MoodEntry $moodEntry): MoodEntryResource
    {
        Gate::authorize('update', $moodEntry);

        return MoodEntryResource::make(
            $this->moods->updateNotes($moodEntry, $request->validated('notes')),
        );
    }

    public function destroy(MoodEntry $moodEntry): Response
    {
        Gate::authorize('delete', $moodEntry);

        $this->moods->delete($moodEntry);

        return response()->noContent();
    }
}
