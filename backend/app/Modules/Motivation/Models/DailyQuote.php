<?php

namespace App\Modules\Motivation\Models;

use App\Shared\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class DailyQuote extends Model
{
    use BelongsToUser;

    protected $table = 'dp_daily_quotes';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'quote_date',
        'timezone',
        'quote',
        'author',
        'category',
        'is_favorite',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_favorite' => 'boolean',
        ];
    }
}
