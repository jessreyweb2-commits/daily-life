<?php

namespace App\Modules\Motivation\Models;

use App\Shared\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class DynamicAffirmation extends Model
{
    use BelongsToUser;

    protected $table = 'dp_dynamic_affirmations';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'context',
        'time_of_day',
        'text',
        'custom_cue',
        'is_custom',
        'is_favorite',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_custom' => 'boolean',
            'is_favorite' => 'boolean',
        ];
    }
}
