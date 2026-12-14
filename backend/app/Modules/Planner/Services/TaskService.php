<?php

namespace App\Modules\Planner\Services;

use App\Models\User;
use App\Modules\Planner\Models\Task;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class TaskService
{
    public function todayDate(User $user): string
    {
        return now($user->timezone ?? config('app.timezone'))->toDateString();
    }

    /**
     * @return Collection<int, Task>
     */
    public function listForDate(User $user, ?string $date = null): Collection
    {
        return Task::query()
            ->ownedBy($user)
            ->where('task_date', $date ?? $this->todayDate($user))
            ->orderByRaw('CASE WHEN completed_at IS NULL THEN 0 ELSE 1 END')
            ->orderByRaw("CASE priority WHEN 'high' THEN 0 WHEN 'medium' THEN 1 ELSE 2 END")
            ->orderBy('due_at')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array{title: string, priority?: string, task_date?: string|null, due_at?: string|null}  $data
     */
    public function create(User $user, array $data): Task
    {
        return Task::query()->create([
            'user_id' => $user->id,
            'title' => $data['title'],
            'priority' => $data['priority'] ?? 'medium',
            'task_date' => $data['task_date'] ?? $this->todayDate($user),
            'due_at' => $this->parseDueAt($user->timezone, $data['due_at'] ?? null),
        ]);
    }

    /**
     * @param  array{title?: string, priority?: string, task_date?: string|null, due_at?: string|null, completed?: bool}  $data
     */
    public function update(Task $task, array $data, ?string $timezone = null): Task
    {
        $task->fill([
            'title' => $data['title'] ?? $task->title,
            'priority' => $data['priority'] ?? $task->priority,
            'task_date' => $data['task_date'] ?? $task->task_date,
            'due_at' => array_key_exists('due_at', $data)
                ? $this->parseDueAt($timezone, $data['due_at'])
                : $task->due_at,
        ]);

        if (array_key_exists('completed', $data)) {
            $task->completed_at = $data['completed']
                ? ($task->completed_at ?? now())
                : null;
        }

        $task->save();

        return $task->refresh();
    }

    public function updateNotes(Task $task, ?string $notes): Task
    {
        $task->forceFill(['notes' => $notes])->save();

        return $task->refresh();
    }

    public function delete(Task $task): void
    {
        $task->delete();
    }

    /**
     * @return Collection<int, Task>
     */
    public function deadlines(User $user): Collection
    {
        return Task::query()
            ->ownedBy($user)
            ->whereNotNull('due_at')
            ->whereNull('completed_at')
            ->orderBy('due_at')
            ->limit(20)
            ->get();
    }

    private function parseDueAt(?string $timezone, ?string $dueAt): ?Carbon
    {
        if ($dueAt === null || $dueAt === '') {
            return null;
        }

        return Carbon::parse($dueAt, $timezone ?? config('app.timezone'))->utc();
    }
}
