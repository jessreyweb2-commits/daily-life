<?php

namespace App\Modules\Motivation\Providers;

use App\Modules\Motivation\Models\DailyAffirmation;
use App\Modules\Motivation\Models\DailyQuote;
use App\Modules\Motivation\Models\DynamicAffirmation;
use App\Modules\Motivation\Policies\DailyAffirmationPolicy;
use App\Modules\Motivation\Policies\DailyQuotePolicy;
use App\Modules\Motivation\Policies\DynamicAffirmationPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class MotivationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(DailyAffirmation::class, DailyAffirmationPolicy::class);
        Gate::policy(DynamicAffirmation::class, DynamicAffirmationPolicy::class);
        Gate::policy(DailyQuote::class, DailyQuotePolicy::class);
    }
}
