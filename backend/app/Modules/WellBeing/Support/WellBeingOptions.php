<?php

namespace App\Modules\WellBeing\Support;

final class WellBeingOptions
{
    /**
     * @var array<string, int>
     */
    public const MOOD_SCORES = [
        'great' => 5,
        'good' => 4,
        'okay' => 3,
        'low' => 2,
        'stressed' => 1,
    ];

    /**
     * @var list<string>
     */
    public const MOODS = [
        'great',
        'good',
        'okay',
        'low',
        'stressed',
    ];

    /**
     * @var list<string>
     */
    public const WEEKDAYS = [
        'mon',
        'tue',
        'wed',
        'thu',
        'fri',
        'sat',
        'sun',
    ];
}
