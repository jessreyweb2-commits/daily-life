<?php

namespace App\Modules\WellBeing\Resources;

use App\Modules\WellBeing\Models\WellBeingCheckIn;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin WellBeingCheckIn
 */
class WellBeingCheckInResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $timezone = $request->user()?->timezone ?? config('app.timezone');
        $now = now($timezone);
        $todayDate = $now->toDateString();
        $todayWeekday = strtolower($now->format('D'));
        $days = $this->days_of_week ?? [];
        $isDueToday = (bool) $this->enabled && ($days === [] || in_array($todayWeekday, $days, true));
        $checkedInToday = $this->last_checked_in_at !== null
            && $this->last_checked_in_at->copy()->timezone($timezone)->toDateString() === $todayDate;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'check_in_time' => $this->check_in_time,
            'days_of_week' => $days,
            'prompt_note' => $this->prompt_note,
            'enabled' => (bool) $this->enabled,
            'is_due_today' => $isDueToday,
            'checked_in_today' => $checkedInToday,
            'last_checked_in_at' => $this->last_checked_in_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
