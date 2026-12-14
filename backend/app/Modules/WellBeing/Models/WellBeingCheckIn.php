<?php

namespace App\Modules\WellBeing\Models;

use App\Shared\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class WellBeingCheckIn extends Model
{
    use BelongsToUser;

    protected $table = 'dp_wellbeing_check_ins';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'title',
        'check_in_time',
        'days_of_week',
        'prompt_note',
        'enabled',
        'last_checked_in_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'days_of_week' => 'array',
            'enabled' => 'boolean',
            'last_checked_in_at' => 'datetime',
        ];
    }
}
