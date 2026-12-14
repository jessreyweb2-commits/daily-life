<?php

use App\Modules\TimeTools\Controllers\AlarmController;
use App\Modules\TimeTools\Controllers\PomodoroController;
use App\Modules\TimeTools\Controllers\SchedulerController;
use Illuminate\Support\Facades\Route;

Route::prefix('time-tools')->middleware(['auth:sanctum', 'role:user'])->group(function () {
    Route::get('alarms', [AlarmController::class, 'index'])
        ->name('api.v1.time-tools.alarms.index');
    Route::post('alarms', [AlarmController::class, 'store'])
        ->name('api.v1.time-tools.alarms.store');
    Route::match(['put', 'patch'], 'alarms/{alarm}', [AlarmController::class, 'update'])
        ->whereNumber('alarm')
        ->name('api.v1.time-tools.alarms.update');
    Route::delete('alarms/{alarm}', [AlarmController::class, 'destroy'])
        ->whereNumber('alarm')
        ->name('api.v1.time-tools.alarms.destroy');

    Route::get('pomodoro/sessions', [PomodoroController::class, 'index'])
        ->name('api.v1.time-tools.pomodoro.sessions.index');
    Route::post('pomodoro/sessions', [PomodoroController::class, 'store'])
        ->name('api.v1.time-tools.pomodoro.sessions.store');
    Route::match(['put', 'patch'], 'pomodoro/sessions/{pomodoroSession}', [PomodoroController::class, 'update'])
        ->whereNumber('pomodoroSession')
        ->name('api.v1.time-tools.pomodoro.sessions.update');
    Route::delete('pomodoro/sessions/{pomodoroSession}', [PomodoroController::class, 'destroy'])
        ->whereNumber('pomodoroSession')
        ->name('api.v1.time-tools.pomodoro.sessions.destroy');

    Route::get('scheduler', [SchedulerController::class, 'index'])
        ->name('api.v1.time-tools.scheduler.index');
    Route::post('scheduler', [SchedulerController::class, 'store'])
        ->name('api.v1.time-tools.scheduler.store');
    Route::match(['put', 'patch'], 'scheduler/{scheduledEvent}', [SchedulerController::class, 'update'])
        ->whereNumber('scheduledEvent')
        ->name('api.v1.time-tools.scheduler.update');
    Route::delete('scheduler/{scheduledEvent}', [SchedulerController::class, 'destroy'])
        ->whereNumber('scheduledEvent')
        ->name('api.v1.time-tools.scheduler.destroy');
});
