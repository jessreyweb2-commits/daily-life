<?php

namespace App\Modules\WellBeing\Models;

use App\Shared\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class MoodReflection extends Model
{
    use BelongsToUser;

    protected $table = 'dp_mood_reflections';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'mood',
        'time_of_day',
        'question',
        'answer',
        'answered_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'answered_at' => 'datetime',
        ];
    }
}
