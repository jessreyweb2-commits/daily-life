<?php

namespace App\Modules\Finance\Controllers;

use App\Models\User;
use App\Modules\Finance\Models\IncomeSource;
use App\Modules\Finance\Services\IncomeProjectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class IncomeProjectionController
{
    public function __construct(private readonly IncomeProjectionService $projections) {}

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('viewAny', IncomeSource::class);

        $validated = $request->validate([
            'months' => ['nullable', 'integer', 'min:1', 'max:12'],
            'currency' => ['nullable', 'string', 'size:3', 'alpha'],
        ]);

        $months = isset($validated['months']) ? (int) $validated['months'] : 6;
        $currency = $validated['currency'] ?? null;

        return response()->json($this->projections->project($user, $months, $currency));
    }
}
