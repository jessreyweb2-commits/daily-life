<?php

namespace App\Modules\Planner\Models;

use App\Shared\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class TimeEntry extends Model
{
    use BelongsToUser;

    protected $table = 'dp_time_entries';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'title',
        'entry_date',
        'minutes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'minutes' => 'integer',
        ];
    }
}
