<?php

namespace App\Modules\WellBeing\Providers;

use App\Modules\WellBeing\Models\MoodEntry;
use App\Modules\WellBeing\Models\MoodReflection;
use App\Modules\WellBeing\Models\WellBeingCheckIn;
use App\Modules\WellBeing\Policies\MoodEntryPolicy;
use App\Modules\WellBeing\Policies\MoodReflectionPolicy;
use App\Modules\WellBeing\Policies\WellBeingCheckInPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class WellBeingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(MoodEntry::class, MoodEntryPolicy::class);
        Gate::policy(MoodReflection::class, MoodReflectionPolicy::class);
        Gate::policy(WellBeingCheckIn::class, WellBeingCheckInPolicy::class);
    }
}
