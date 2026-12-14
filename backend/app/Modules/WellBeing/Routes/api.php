<?php

use App\Modules\WellBeing\Controllers\AdaptiveQuestionController;
use App\Modules\WellBeing\Controllers\MoodEntryController;
use App\Modules\WellBeing\Controllers\WellBeingCheckInController;
use Illuminate\Support\Facades\Route;

Route::prefix('well-being')->middleware(['auth:sanctum', 'role:user'])->group(function () {
    Route::get('mood-entries', [MoodEntryController::class, 'index'])
        ->name('api.v1.well-being.mood-entries.index');
    Route::post('mood-entries', [MoodEntryController::class, 'store'])
        ->name('api.v1.well-being.mood-entries.store');
    Route::match(['put', 'patch'], 'mood-entries/{moodEntry}', [MoodEntryController::class, 'update'])
        ->whereNumber('moodEntry')
        ->name('api.v1.well-being.mood-entries.update');
    Route::match(['put', 'patch'], 'mood-entries/{moodEntry}/notes', [MoodEntryController::class, 'updateNotes'])
        ->whereNumber('moodEntry')
        ->name('api.v1.well-being.mood-entries.notes');
    Route::delete('mood-entries/{moodEntry}', [MoodEntryController::class, 'destroy'])
        ->whereNumber('moodEntry')
        ->name('api.v1.well-being.mood-entries.destroy');

    Route::get('adaptive-questions', [AdaptiveQuestionController::class, 'index'])
        ->name('api.v1.well-being.adaptive-questions.index');
    Route::post('adaptive-questions/prompt', [AdaptiveQuestionController::class, 'prompt'])
        ->name('api.v1.well-being.adaptive-questions.prompt');
    Route::match(['put', 'patch'], 'adaptive-questions/{moodReflection}', [AdaptiveQuestionController::class, 'update'])
        ->whereNumber('moodReflection')
        ->name('api.v1.well-being.adaptive-questions.update');
    Route::delete('adaptive-questions/{moodReflection}', [AdaptiveQuestionController::class, 'destroy'])
        ->whereNumber('moodReflection')
        ->name('api.v1.well-being.adaptive-questions.destroy');

    Route::get('check-ins', [WellBeingCheckInController::class, 'index'])
        ->name('api.v1.well-being.check-ins.index');
    Route::post('check-ins', [WellBeingCheckInController::class, 'store'])
        ->name('api.v1.well-being.check-ins.store');
    Route::match(['put', 'patch'], 'check-ins/{wellBeingCheckIn}', [WellBeingCheckInController::class, 'update'])
        ->whereNumber('wellBeingCheckIn')
        ->name('api.v1.well-being.check-ins.update');
    Route::delete('check-ins/{wellBeingCheckIn}', [WellBeingCheckInController::class, 'destroy'])
        ->whereNumber('wellBeingCheckIn')
        ->name('api.v1.well-being.check-ins.destroy');
});
