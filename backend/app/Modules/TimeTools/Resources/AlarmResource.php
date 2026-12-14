<?php

namespace App\Modules\TimeTools\Resources;

use App\Modules\TimeTools\Models\Alarm;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Alarm
 */
class AlarmResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'alarm_time' => substr((string) $this->alarm_time, 0, 5),
            'days_of_week' => $this->days_of_week ?? [],
            'enabled' => (bool) $this->enabled,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
