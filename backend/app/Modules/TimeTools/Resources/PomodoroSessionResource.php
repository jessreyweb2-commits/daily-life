<?php

namespace App\Modules\TimeTools\Resources;

use App\Modules\TimeTools\Models\PomodoroSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PomodoroSession
 */
class PomodoroSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $remainingSeconds = $this->remaining_seconds;

        if ($this->status === 'running' && $this->started_at !== null) {
            $elapsed = max(0, (int) $this->started_at->diffInSeconds(now()));
            $remainingSeconds = max(0, $this->remaining_seconds - $elapsed);
        }

        return [
            'id' => $this->id,
            'label' => $this->label,
            'mode' => $this->mode,
            'focus_minutes' => $this->focus_minutes,
            'break_minutes' => $this->break_minutes,
            'status' => $this->status,
            'remaining_seconds' => $remainingSeconds,
            'started_at' => $this->started_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
