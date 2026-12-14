<?php

use App\Modules\Motivation\Controllers\DailyAffirmationController;
use App\Modules\Motivation\Controllers\DailyQuoteController;
use App\Modules\Motivation\Controllers\DynamicAffirmationController;
use Illuminate\Support\Facades\Route;

Route::prefix('motivation')->middleware(['auth:sanctum', 'role:user'])->group(function () {
    Route::get('affirmations/today', [DailyAffirmationController::class, 'today'])
        ->name('api.v1.motivation.affirmations.today');
    Route::get('affirmations', [DailyAffirmationController::class, 'index'])
        ->name('api.v1.motivation.affirmations.index');
    Route::match(['put', 'patch'], 'affirmations/{dailyAffirmation}', [DailyAffirmationController::class, 'update'])
        ->whereNumber('dailyAffirmation')
        ->name('api.v1.motivation.affirmations.update');

    Route::get('dynamic-affirmations', [DynamicAffirmationController::class, 'index'])
        ->name('api.v1.motivation.dynamic-affirmations.index');
    Route::post('dynamic-affirmations/generate', [DynamicAffirmationController::class, 'generate'])
        ->name('api.v1.motivation.dynamic-affirmations.generate');
    Route::post('dynamic-affirmations', [DynamicAffirmationController::class, 'store'])
        ->name('api.v1.motivation.dynamic-affirmations.store');
    Route::match(['put', 'patch'], 'dynamic-affirmations/{dynamicAffirmation}', [DynamicAffirmationController::class, 'update'])
        ->whereNumber('dynamicAffirmation')
        ->name('api.v1.motivation.dynamic-affirmations.update');
    Route::delete('dynamic-affirmations/{dynamicAffirmation}', [DynamicAffirmationController::class, 'destroy'])
        ->whereNumber('dynamicAffirmation')
        ->name('api.v1.motivation.dynamic-affirmations.destroy');

    Route::get('quotes/today', [DailyQuoteController::class, 'today'])
        ->name('api.v1.motivation.quotes.today');
    Route::get('quotes', [DailyQuoteController::class, 'index'])
        ->name('api.v1.motivation.quotes.index');
    Route::match(['put', 'patch'], 'quotes/{dailyQuote}', [DailyQuoteController::class, 'update'])
        ->whereNumber('dailyQuote')
        ->name('api.v1.motivation.quotes.update');
});
