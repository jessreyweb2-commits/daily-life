<?php

namespace App\Modules\Motivation\Resources;

use App\Modules\Motivation\Models\DynamicAffirmation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DynamicAffirmation
 */
class DynamicAffirmationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'context' => $this->context,
            'time_of_day' => $this->time_of_day,
            'text' => $this->text,
            'custom_cue' => $this->custom_cue,
            'is_custom' => (bool) $this->is_custom,
            'is_favorite' => (bool) $this->is_favorite,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
