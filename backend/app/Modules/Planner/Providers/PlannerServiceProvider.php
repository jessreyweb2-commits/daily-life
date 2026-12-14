<?php

namespace App\Modules\Planner\Providers;

use App\Modules\Planner\Models\DailyPlan;
use App\Modules\Planner\Models\Task;
use App\Modules\Planner\Models\TimeEntry;
use App\Modules\Planner\Policies\DailyPlanPolicy;
use App\Modules\Planner\Policies\TaskPolicy;
use App\Modules\Planner\Policies\TimeEntryPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class PlannerServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(DailyPlan::class, DailyPlanPolicy::class);
        Gate::policy(Task::class, TaskPolicy::class);
        Gate::policy(TimeEntry::class, TimeEntryPolicy::class);
    }
}
