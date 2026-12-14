<?php

namespace App\Modules\Planner\Controllers;

use App\Models\User;
use App\Modules\Planner\Models\DailyPlan;
use App\Modules\Planner\Requests\DailyPlanItemRequest;
use App\Modules\Planner\Resources\DailyPlanResource;
use App\Modules\Planner\Services\DailyPlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DailyPlanController
{
    public function __construct(private readonly DailyPlanService $dailyPlans) {}

    public function today(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('create', DailyPlan::class);

        return $this->respond($this->dailyPlans->forToday($user));
    }

    public function storeItem(DailyPlanItemRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->respond(
            $this->dailyPlans->addItem($user, $request->validated()),
        );
    }

    public function updateItem(DailyPlanItemRequest $request, int $item): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->respond(
            $this->dailyPlans->updateItem($user, $item, $request->validated()),
        );
    }

    public function destroyItem(Request $request, int $item): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->respond($this->dailyPlans->deleteItem($user, $item));
    }

    private function respond(DailyPlan $plan): JsonResponse
    {
        return DailyPlanResource::make($plan)
            ->response()
            ->setStatusCode(200);
    }
}
