<?php

namespace App\Modules\Motivation\Models;

use App\Shared\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class DailyAffirmation extends Model
{
    use BelongsToUser;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'affirmation_date',
        'timezone',
        'text',
        'theme',
        'acknowledged_at',
        'is_favorite',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'acknowledged_at' => 'datetime',
            'is_favorite' => 'boolean',
        ];
    }
}
