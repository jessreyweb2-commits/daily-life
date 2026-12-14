<?php

namespace App\Modules\Planner\Services;

use App\Models\User;
use App\Modules\Planner\Models\DailyPlan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class DailyPlanService
{
    /**
     * Return the authenticated user's plan for their current local date,
     * generating it from the automatic template when it does not exist yet.
     */
    public function forToday(User $user): DailyPlan
    {
        $timezone = $user->timezone;

        if (! $user->hasCompletedOnboarding() || $timezone === null) {
            throw ValidationException::withMessages([
                'timezone' => 'Complete onboarding before opening your daily plan.',
            ]);
        }

        $localDate = now($timezone)->toDateString();

        return DB::transaction(function () use ($user, $timezone, $localDate): DailyPlan {
            $plan = DailyPlan::query()
                ->ownedBy($user)
                ->where('plan_date', $localDate)
                ->lockForUpdate()
                ->first();

            if ($plan !== null) {
                return $plan->load('items');
            }

            $plan = DailyPlan::query()->create([
                'user_id' => $user->id,
                'plan_date' => $localDate,
                'timezone' => $timezone,
                'generated_at' => now(),
            ]);

            foreach (config('planner.daily_plan.slots', []) as $position => $slot) {
                $plan->items()->create([
                    'title' => $slot['title'],
                    'description' => $slot['description'] ?? null,
                    'category' => $slot['category'],
                    'start_time' => $slot['start_time'],
                    'end_time' => $slot['end_time'],
                    'position' => $position,
                ]);
            }

            return $plan->load('items');
        });
    }

    /**
     * @param  array{title: string, description?: string|null, category: string, start_time: string, end_time: string}  $data
     */
    public function addItem(User $user, array $data): DailyPlan
    {
        $plan = $this->forToday($user);
        Gate::authorize('update', $plan);

        DB::transaction(function () use ($plan, $data): void {
            $nextPosition = ((int) $plan->items()->max('position')) + 1;

            $plan->items()->create([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'category' => $data['category'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'position' => $nextPosition,
            ]);

            $this->personalize($plan);
            $this->reorderItems($plan);
        });

        return $plan->load('items');
    }

    /**
     * @param  array{title: string, description?: string|null, category: string, start_time: string, end_time: string}  $data
     */
    public function updateItem(User $user, int $itemId, array $data): DailyPlan
    {
        $plan = $this->forToday($user);
        Gate::authorize('update', $plan);

        DB::transaction(function () use ($plan, $itemId, $data): void {
            $item = $plan->items()->whereKey($itemId)->firstOrFail();

            $item->update([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'category' => $data['category'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
            ]);

            $this->personalize($plan);
            $this->reorderItems($plan);
        });

        return $plan->load('items');
    }

    public function deleteItem(User $user, int $itemId): DailyPlan
    {
        $plan = $this->forToday($user);
        Gate::authorize('update', $plan);

        DB::transaction(function () use ($plan, $itemId): void {
            $item = $plan->items()->whereKey($itemId)->firstOrFail();

            $item->delete();

            $this->personalize($plan);
            $this->reorderItems($plan);
        });

        return $plan->load('items');
    }

    private function personalize(DailyPlan $plan): void
    {
        $plan->forceFill(['personalized_at' => now()])->save();
    }

    private function reorderItems(DailyPlan $plan): void
    {
        $position = 0;

        foreach ($plan->items()->reorder()->orderBy('start_time')->orderBy('id')->get() as $item) {
            if ($item->position !== $position) {
                $item->forceFill(['position' => $position])->save();
            }

            $position++;
        }
    }
}
