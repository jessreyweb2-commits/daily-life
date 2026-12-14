<?php

namespace App\Modules\Motivation\Resources;

use App\Modules\Motivation\Models\DailyQuote;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DailyQuote
 */
class DailyQuoteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->quote_date,
            'timezone' => $this->timezone,
            'quote' => $this->quote,
            'author' => $this->author,
            'category' => $this->category,
            'is_favorite' => (bool) $this->is_favorite,
        ];
    }
}
