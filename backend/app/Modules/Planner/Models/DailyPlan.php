<?php

namespace App\Modules\Planner\Models;

use App\Shared\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailyPlan extends Model
{
    use BelongsToUser;

    protected $table = 'dp_daily_plans';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'plan_date',
        'timezone',
        'generated_at',
        'personalized_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'generated_at' => 'datetime',
            'personalized_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(DailyPlanItem::class)->orderBy('position');
    }
}
