<?php

use App\Modules\Finance\Controllers\ExpenseController;
use App\Modules\Finance\Controllers\IncomeProjectionController;
use App\Modules\Finance\Controllers\IncomeSourceController;
use Illuminate\Support\Facades\Route;

Route::prefix('finance')->middleware(['auth:sanctum', 'role:user'])->group(function () {
    Route::get('income-sources', [IncomeSourceController::class, 'index'])
        ->name('api.v1.finance.income-sources.index');
    Route::post('income-sources', [IncomeSourceController::class, 'store'])
        ->name('api.v1.finance.income-sources.store');
    Route::match(['put', 'patch'], 'income-sources/{incomeSource}', [IncomeSourceController::class, 'update'])
        ->whereNumber('incomeSource')
        ->name('api.v1.finance.income-sources.update');
    Route::match(['put', 'patch'], 'income-sources/{incomeSource}/details', [IncomeSourceController::class, 'updateDetails'])
        ->whereNumber('incomeSource')
        ->name('api.v1.finance.income-sources.details');
    Route::delete('income-sources/{incomeSource}', [IncomeSourceController::class, 'destroy'])
        ->whereNumber('incomeSource')
        ->name('api.v1.finance.income-sources.destroy');

    Route::get('income-projection', [IncomeProjectionController::class, 'index'])
        ->name('api.v1.finance.income-projection.index');

    Route::get('expenses', [ExpenseController::class, 'index'])
        ->name('api.v1.finance.expenses.index');
    Route::post('expenses', [ExpenseController::class, 'store'])
        ->name('api.v1.finance.expenses.store');
    Route::match(['put', 'patch'], 'expenses/{expense}', [ExpenseController::class, 'update'])
        ->whereNumber('expense')
        ->name('api.v1.finance.expenses.update');
    Route::delete('expenses/{expense}', [ExpenseController::class, 'destroy'])
        ->whereNumber('expense')
        ->name('api.v1.finance.expenses.destroy');
});
