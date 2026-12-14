<?php

namespace App\Modules\WellBeing\Controllers;

use App\Models\User;
use App\Modules\WellBeing\Models\MoodReflection;
use App\Modules\WellBeing\Requests\PromptAdaptiveQuestionRequest;
use App\Modules\WellBeing\Requests\UpdateMoodReflectionRequest;
use App\Modules\WellBeing\Resources\MoodReflectionResource;
use App\Modules\WellBeing\Services\AdaptiveMoodQuestionService;
use App\Modules\WellBeing\Support\WellBeingOptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AdaptiveQuestionController
{
    public function __construct(private readonly AdaptiveMoodQuestionService $questions) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('viewAny', MoodReflection::class);

        $validated = $request->validate([
            'mood' => ['nullable', 'string', Rule::in(WellBeingOptions::MOODS)],
        ]);

        return MoodReflectionResource::collection(
            $this->questions->listForUser($user, $validated['mood'] ?? null),
        )->additional([
            'meta' => [
                'time_of_day' => $this->questions->timeOfDay($user),
                'recommended_mood' => $this->questions->recommendedMood($user),
            ],
        ]);
    }

    public function prompt(PromptAdaptiveQuestionRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('create', MoodReflection::class);

        $validated = $request->validated();

        return MoodReflectionResource::make(
            $this->questions->generatePrompt(
                $user,
                $validated['mood'] ?? null,
                $validated['answer'] ?? null,
            ),
        )
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        UpdateMoodReflectionRequest $request,
        MoodReflection $moodReflection,
    ): MoodReflectionResource {
        Gate::authorize('update', $moodReflection);

        return MoodReflectionResource::make(
            $this->questions->updateAnswer($moodReflection, $request->validated('answer')),
        );
    }

    public function destroy(MoodReflection $moodReflection): Response
    {
        Gate::authorize('delete', $moodReflection);

        $this->questions->delete($moodReflection);

        return response()->noContent();
    }
}
