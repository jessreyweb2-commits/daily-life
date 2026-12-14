<?php

namespace App\Modules\TimeTools\Models;

use App\Shared\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class PomodoroSession extends Model
{
    use BelongsToUser;

    protected $table = 'dp_pomodoro_sessions';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'label',
        'mode',
        'focus_minutes',
        'break_minutes',
        'status',
        'remaining_seconds',
        'started_at',
        'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'focus_minutes' => 'integer',
            'break_minutes' => 'integer',
            'remaining_seconds' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}
