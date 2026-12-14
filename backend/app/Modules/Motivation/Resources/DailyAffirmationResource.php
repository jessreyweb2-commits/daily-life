<?php

namespace App\Modules\Motivation\Resources;

use App\Modules\Motivation\Models\DailyAffirmation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DailyAffirmation
 */
class DailyAffirmationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->affirmation_date,
            'timezone' => $this->timezone,
            'text' => $this->text,
            'theme' => $this->theme,
            'acknowledged' => $this->acknowledged_at !== null,
            'acknowledged_at' => $this->acknowledged_at?->toIso8601String(),
            'is_favorite' => (bool) $this->is_favorite,
        ];
    }
}
