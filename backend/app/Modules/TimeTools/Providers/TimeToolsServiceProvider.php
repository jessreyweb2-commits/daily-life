<?php

namespace App\Modules\TimeTools\Providers;

use App\Modules\TimeTools\Models\Alarm;
use App\Modules\TimeTools\Models\PomodoroSession;
use App\Modules\TimeTools\Models\ScheduledEvent;
use App\Modules\TimeTools\Policies\AlarmPolicy;
use App\Modules\TimeTools\Policies\PomodoroSessionPolicy;
use App\Modules\TimeTools\Policies\ScheduledEventPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class TimeToolsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Alarm::class, AlarmPolicy::class);
        Gate::policy(PomodoroSession::class, PomodoroSessionPolicy::class);
        Gate::policy(ScheduledEvent::class, ScheduledEventPolicy::class);
    }
}
