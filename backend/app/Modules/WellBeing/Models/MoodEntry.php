<?php

namespace App\Modules\WellBeing\Models;

use App\Shared\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class MoodEntry extends Model
{
    use BelongsToUser;

    protected $table = 'dp_mood_entries';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'entry_date',
        'mood',
        'mood_score',
        'energy_level',
        'stress_level',
        'tags',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mood_score' => 'integer',
            'energy_level' => 'integer',
            'stress_level' => 'integer',
            'tags' => 'array',
        ];
    }
}
