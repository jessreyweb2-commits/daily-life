<?php

use App\Modules\Planner\Controllers\DailyPlanController;
use App\Modules\Planner\Controllers\OnboardingController;
use App\Modules\Planner\Controllers\TaskController;
use App\Modules\Planner\Controllers\TimeEntryController;
use Illuminate\Support\Facades\Route;

Route::prefix('planner')->group(function () {
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('onboarding/complete', [OnboardingController::class, 'complete'])
            ->name('api.v1.planner.onboarding.complete');
    });

    Route::middleware(['auth:sanctum', 'role:user'])->group(function () {
        Route::get('daily-plan/today', [DailyPlanController::class, 'today'])
            ->name('api.v1.planner.daily-plan.today');

        Route::post('daily-plan/today/items', [DailyPlanController::class, 'storeItem'])
            ->name('api.v1.planner.daily-plan.items.store');
        Route::match(['put', 'patch'], 'daily-plan/today/items/{item}', [DailyPlanController::class, 'updateItem'])
            ->whereNumber('item')
            ->name('api.v1.planner.daily-plan.items.update');
        Route::delete('daily-plan/today/items/{item}', [DailyPlanController::class, 'destroyItem'])
            ->whereNumber('item')
            ->name('api.v1.planner.daily-plan.items.destroy');

        Route::get('tasks', [TaskController::class, 'index'])
            ->name('api.v1.planner.tasks.index');
        Route::post('tasks', [TaskController::class, 'store'])
            ->name('api.v1.planner.tasks.store');
        Route::match(['put', 'patch'], 'tasks/{task}', [TaskController::class, 'update'])
            ->whereNumber('task')
            ->name('api.v1.planner.tasks.update');
        Route::delete('tasks/{task}', [TaskController::class, 'destroy'])
            ->whereNumber('task')
            ->name('api.v1.planner.tasks.destroy');
        Route::match(['put', 'patch'], 'tasks/{task}/notes', [TaskController::class, 'updateNotes'])
            ->whereNumber('task')
            ->name('api.v1.planner.tasks.notes.update');

        Route::get('deadlines', [TaskController::class, 'deadlines'])
            ->name('api.v1.planner.deadlines.index');

        Route::get('time-entries', [TimeEntryController::class, 'index'])
            ->name('api.v1.planner.time-entries.index');
        Route::post('time-entries', [TimeEntryController::class, 'store'])
            ->name('api.v1.planner.time-entries.store');
        Route::match(['put', 'patch'], 'time-entries/{timeEntry}', [TimeEntryController::class, 'update'])
            ->whereNumber('timeEntry')
            ->name('api.v1.planner.time-entries.update');
        Route::delete('time-entries/{timeEntry}', [TimeEntryController::class, 'destroy'])
            ->whereNumber('timeEntry')
            ->name('api.v1.planner.time-entries.destroy');
    });
});
