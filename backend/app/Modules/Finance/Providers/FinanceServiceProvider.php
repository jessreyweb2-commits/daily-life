<?php

namespace App\Modules\Finance\Providers;

use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\IncomeSource;
use App\Modules\Finance\Policies\ExpensePolicy;
use App\Modules\Finance\Policies\IncomeSourcePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class FinanceServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(IncomeSource::class, IncomeSourcePolicy::class);
        Gate::policy(Expense::class, ExpensePolicy::class);
    }
}
