<?php

namespace App\Modules\Finance\Controllers;

use App\Models\User;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Requests\StoreExpenseRequest;
use App\Modules\Finance\Requests\UpdateExpenseRequest;
use App\Modules\Finance\Resources\ExpenseResource;
use App\Modules\Finance\Services\ExpenseService;
use App\Modules\Finance\Support\FinanceOptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ExpenseController
{
    public function __construct(private readonly ExpenseService $expenses) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('viewAny', Expense::class);

        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'month' => ['nullable', 'date_format:Y-m'],
            'category' => ['nullable', 'string', Rule::in(FinanceOptions::EXPENSE_CATEGORIES)],
            'all' => ['nullable', 'boolean'],
        ]);

        $result = $this->expenses->listForUser($user, $validated);

        return ExpenseResource::collection($result['expenses'])->additional([
            'meta' => $result['meta'],
        ]);
    }

    public function store(StoreExpenseRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('create', Expense::class);

        return ExpenseResource::make($this->expenses->create($user, $request->validated()))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateExpenseRequest $request, Expense $expense): ExpenseResource
    {
        Gate::authorize('update', $expense);

        return ExpenseResource::make($this->expenses->update($expense, $request->validated()));
    }

    public function destroy(Expense $expense): Response
    {
        Gate::authorize('delete', $expense);

        $this->expenses->delete($expense);

        return response()->noContent();
    }
}
