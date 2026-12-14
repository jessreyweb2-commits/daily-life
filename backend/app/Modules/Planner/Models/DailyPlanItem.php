<?php

namespace App\Modules\Planner\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyPlanItem extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'daily_plan_id',
        'title',
        'description',
        'category',
        'start_time',
        'end_time',
        'position',
    ];

    public function dailyPlan(): BelongsTo
    {
        return $this->belongsTo(DailyPlan::class);
    }
}
