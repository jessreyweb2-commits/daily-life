<?php

namespace App\Modules\WellBeing\Resources;

use App\Modules\WellBeing\Models\MoodReflection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MoodReflection
 */
class MoodReflectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'mood' => $this->mood,
            'time_of_day' => $this->time_of_day,
            'question' => $this->question,
            'answer' => $this->answer,
            'answered_at' => $this->answered_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
