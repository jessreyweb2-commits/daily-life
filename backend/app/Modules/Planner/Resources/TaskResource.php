<?php

namespace App\Modules\Planner\Resources;

use App\Modules\Planner\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Task
 */
class TaskResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'notes' => $this->notes,
            'priority' => $this->priority->value,
            'task_date' => $this->task_date,
            'due_at' => $this->due_at?->toIso8601String(),
            'completed' => $this->isCompleted(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'deadline_status' => $this->deadlineStatus($request),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    private function deadlineStatus(Request $request): string
    {
        if ($this->due_at === null) {
            return 'none';
        }

        if ($this->isCompleted()) {
            return 'completed';
        }

        $timezone = $request->user()?->timezone ?? config('app.timezone');
        $due = $this->due_at->copy()->setTimezone($timezone);
        $now = now($timezone);

        if ($due->lt($now)) {
            return 'overdue';
        }

        if ($due->isSameDay($now)) {
            return 'due_today';
        }

        return 'upcoming';
    }
}
