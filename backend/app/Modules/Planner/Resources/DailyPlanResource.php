<?php

namespace App\Modules\Planner\Resources;

use App\Modules\Planner\Models\DailyPlan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DailyPlan
 */
class DailyPlanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->plan_date,
            'timezone' => $this->timezone,
            'generated_at' => $this->generated_at?->toIso8601String(),
            'personalized_at' => $this->personalized_at?->toIso8601String(),
            'items' => DailyPlanItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
