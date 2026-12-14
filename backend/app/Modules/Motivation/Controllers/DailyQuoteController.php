<?php

namespace App\Modules\Motivation\Controllers;

use App\Models\User;
use App\Modules\Motivation\Models\DailyQuote;
use App\Modules\Motivation\Requests\UpdateDailyQuoteRequest;
use App\Modules\Motivation\Resources\DailyQuoteResource;
use App\Modules\Motivation\Services\DailyQuoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class DailyQuoteController
{
    public function __construct(private readonly DailyQuoteService $quotes) {}

    public function today(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('create', DailyQuote::class);

        return DailyQuoteResource::make($this->quotes->forToday($user))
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

        Gate::authorize('viewAny', DailyQuote::class);

        return DailyQuoteResource::collection(
            $this->quotes->history($user, (bool) ($validated['favorites'] ?? false)),
        );
    }

    public function update(UpdateDailyQuoteRequest $request, DailyQuote $dailyQuote): DailyQuoteResource
    {
        Gate::authorize('update', $dailyQuote);

        return DailyQuoteResource::make(
            $this->quotes->update($dailyQuote, $request->validated()),
        );
    }
}
