<?php

return [

    /*
    |--------------------------------------------------------------------------
    | API Version
    |--------------------------------------------------------------------------
    |
    | The single API version exposed by the backend. All endpoints live under
    | the /api/v1 prefix. A future version must be introduced alongside this
    | one rather than replacing it in place.
    |
    */

    'api_version' => 'v1',

    /*
    |--------------------------------------------------------------------------
    | Initial Administrator
    |--------------------------------------------------------------------------
    |
    | Used by DatabaseSeeder. These values are intentionally empty by default;
    | set them locally (never commit real credentials) before running
    | `php artisan db:seed`.
    |
    */

    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrator'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Automatic Daily Plan
    |--------------------------------------------------------------------------
    |
    | A02 generates one plan per user per local date from this template. Later
    | planning features may personalize these blocks, but the automatic
    | template must remain deterministic.
    |
    */

    'daily_plan' => [
        'slots' => [
            [
                'start_time' => '08:00',
                'end_time' => '08:30',
                'title' => 'Morning kickoff',
                'description' => 'Review your priorities and set an intention for the day.',
                'category' => 'routine',
            ],
            [
                'start_time' => '08:30',
                'end_time' => '10:00',
                'title' => 'Deep work',
                'description' => 'Protect this block for your most important task.',
                'category' => 'focus',
            ],
            [
                'start_time' => '10:00',
                'end_time' => '10:15',
                'title' => 'Refocus break',
                'description' => 'Step away from the screen, stretch and reset.',
                'category' => 'break',
            ],
            [
                'start_time' => '10:15',
                'end_time' => '12:00',
                'title' => 'Priority focus',
                'description' => 'Continue high-value work while your energy is high.',
                'category' => 'focus',
            ],
            [
                'start_time' => '12:00',
                'end_time' => '13:00',
                'title' => 'Lunch and recharge',
                'description' => 'Take a proper break away from your workspace.',
                'category' => 'meal',
            ],
            [
                'start_time' => '13:00',
                'end_time' => '15:00',
                'title' => 'Afternoon focus',
                'description' => 'Work through the next important item on your list.',
                'category' => 'focus',
            ],
            [
                'start_time' => '15:00',
                'end_time' => '15:15',
                'title' => 'Movement break',
                'description' => 'Stretch, hydrate and reset your attention.',
                'category' => 'break',
            ],
            [
                'start_time' => '15:15',
                'end_time' => '16:30',
                'title' => 'Loose ends',
                'description' => 'Clear small tasks, replies and follow-ups.',
                'category' => 'routine',
            ],
            [
                'start_time' => '16:30',
                'end_time' => '17:00',
                'title' => 'Daily review',
                'description' => "Review progress and note tomorrow's first step.",
                'category' => 'review',
            ],
        ],
    ],

];
