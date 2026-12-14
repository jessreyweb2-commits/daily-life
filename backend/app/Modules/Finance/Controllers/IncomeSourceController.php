<?php

namespace App\Modules\Finance\Controllers;

use App\Models\User;
use App\Modules\Finance\Models\IncomeSource;
use App\Modules\Finance\Requests\StoreIncomeSourceRequest;
use App\Modules\Finance\Requests\UpdateIncomeDetailsRequest;
use App\Modules\Finance\Requests\UpdateIncomeSourceRequest;
use App\Modules\Finance\Resources\IncomeSourceResource;
use App\Modules\Finance\Services\IncomeSourceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class IncomeSourceController
{
    public function __construct(private readonly IncomeSourceService $sources) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('viewAny', IncomeSource::class);

        $validated = $request->validate([
            'active' => ['nullable', 'boolean'],
        ]);

        $activeOnly = array_key_exists('active', $validated) && $validated['active'] !== null
            ? (bool) $validated['active']
            : null;

        return IncomeSourceResource::collection($this->sources->listForUser($user, $activeOnly));
    }

    public function store(StoreIncomeSourceRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('create', IncomeSource::class);

        return IncomeSourceResource::make($this->sources->create($user, $request->validated()))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateIncomeSourceRequest $request, IncomeSource $incomeSource): IncomeSourceResource
    {
        Gate::authorize('update', $incomeSource);

        return IncomeSourceResource::make($this->sources->update($incomeSource, $request->validated()));
    }

    public function updateDetails(UpdateIncomeDetailsRequest $request, IncomeSource $incomeSource): IncomeSourceResource
    {
        Gate::authorize('update', $incomeSource);

        return IncomeSourceResource::make($this->sources->updateDetails($incomeSource, $request->validated()));
    }

    public function destroy(IncomeSource $incomeSource): Response
    {
        Gate::authorize('delete', $incomeSource);

        $this->sources->delete($incomeSource);

        return response()->noContent();
    }
}
