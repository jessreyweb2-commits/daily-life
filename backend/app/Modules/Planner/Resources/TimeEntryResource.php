<?php

namespace App\Modules\Planner\Resources;

use App\Modules\Planner\Models\TimeEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TimeEntry
 */
class TimeEntryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'entry_date' => $this->entry_date,
            'minutes' => $this->minutes,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
