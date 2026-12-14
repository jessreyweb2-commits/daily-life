<?php

namespace App\Modules\TimeTools\Models;

use App\Shared\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class Alarm extends Model
{
    use BelongsToUser;

    protected $table = 'dp_alarms';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'label',
        'alarm_time',
        'days_of_week',
        'enabled',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'days_of_week' => 'array',
            'enabled' => 'boolean',
        ];
    }
}
