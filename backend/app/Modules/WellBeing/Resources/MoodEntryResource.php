<?php

namespace App\Modules\WellBeing\Resources;

use App\Modules\WellBeing\Models\MoodEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MoodEntry
 */
class MoodEntryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'entry_date' => $this->entry_date,
            'mood' => $this->mood,
            'mood_score' => (int) $this->mood_score,
            'energy_level' => $this->energy_level,
            'stress_level' => $this->stress_level,
            'tags' => $this->tags ?? [],
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
