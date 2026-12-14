<?php

namespace App\Modules\Motivation\Controllers;

use App\Models\User;
use App\Modules\Motivation\Models\DynamicAffirmation;
use App\Modules\Motivation\Requests\GenerateDynamicAffirmationRequest;
use App\Modules\Motivation\Requests\StoreDynamicAffirmationRequest;
use App\Modules\Motivation\Requests\UpdateDynamicAffirmationRequest;
use App\Modules\Motivation\Resources\DynamicAffirmationResource;
use App\Modules\Motivation\Services\DynamicAffirmationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class DynamicAffirmationController
{
    public function __construct(private readonly DynamicAffirmationService $affirmations) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'context' => ['nullable', 'in:focus,calm,energy,confidence,reset'],
            'favorites' => ['nullable', 'boolean'],
        ]);

        /** @var User $user */
        $user = $request->user();

        Gate::authorize('viewAny', DynamicAffirmation::class);

        return DynamicAffirmationResource::collection(
            $this->affirmations->listForUser(
                $user,
                $validated['context'] ?? null,
                (bool) ($validated['favorites'] ?? false),
            ),
        )->additional([
            'meta' => [
                'time_of_day' => $this->affirmations->timeOfDay($user),
            ],
        ]);
    }

    public function generate(GenerateDynamicAffirmationRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('create', DynamicAffirmation::class);

        $validated = $request->validated();

        return DynamicAffirmationResource::make(
            $this->affirmations->generate(
                $user,
                $validated['context'],
                $validated['custom_cue'] ?? null,
            ),
        )->response()->setStatusCode(201);
    }

    public function store(StoreDynamicAffirmationRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('create', DynamicAffirmation::class);

        return DynamicAffirmationResource::make(
            $this->affirmations->createCustom($user, $request->validated()),
        )->response()->setStatusCode(201);
    }

    public function update(
        UpdateDynamicAffirmationRequest $request,
        DynamicAffirmation $dynamicAffirmation,
    ): DynamicAffirmationResource {
        Gate::authorize('update', $dynamicAffirmation);

        return DynamicAffirmationResource::make(
            $this->affirmations->update($dynamicAffirmation, $request->validated()),
        );
    }

    public function destroy(DynamicAffirmation $dynamicAffirmation): Response
    {
        Gate::authorize('delete', $dynamicAffirmation);

        $this->affirmations->delete($dynamicAffirmation);

        return response()->noContent();
    }
}
