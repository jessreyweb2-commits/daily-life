<?php

namespace App\Modules\TimeTools\Services;

use App\Models\User;
use App\Modules\TimeTools\Models\ScheduledEvent;
use Illuminate\Database\Eloquent\Collection;

class ScheduledEventService
{
    public function todayDate(User $user): string
    {
        return now($user->timezone ?? config('app.timezone'))->toDateString();
    }

    /**
     * @return Collection<int, ScheduledEvent>
     */
    public function listForUser(
        User $user,
        ?string $date = null,
        ?string $from = null,
        ?string $to = null,
    ): Collection {
        $query = ScheduledEvent::query()->ownedBy($user);

        if ($date !== null) {
            $query->where('scheduled_date', $date);
        } elseif ($from !== null || $to !== null) {
            if ($from !== null) {
                $query->where('scheduled_date', '>=', $from);
            }
            if ($to !== null) {
                $query->where('scheduled_date', '<=', $to);
            }
        } else {
            $query->where('scheduled_date', '>=', $this->todayDate($user));
        }

        return $query
            ->orderBy('scheduled_date')
            ->orderBy('start_time')
            ->orderBy('id')
            ->limit(50)
            ->get();
    }

    /**
     * @param  array{title: string, notes?: string|null, scheduled_date: string, start_time: string, end_time: string}  $data
     */
    public function create(User $user, array $data): ScheduledEvent
    {
        return ScheduledEvent::query()->create([
            'user_id' => $user->id,
            'title' => $data['title'],
            'notes' => $data['notes'] ?? null,
            'scheduled_date' => $data['scheduled_date'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'status' => 'scheduled',
        ]);
    }

    /**
     * @param  array{title?: string, notes?: string|null, scheduled_date?: string, start_time?: string, end_time?: string, status?: string}  $data
     */
    public function update(ScheduledEvent $event, array $data): ScheduledEvent
    {
        $event->fill([
            'title' => $data['title'] ?? $event->title,
            'notes' => array_key_exists('notes', $data) ? $data['notes'] : $event->notes,
            'scheduled_date' => $data['scheduled_date'] ?? $event->scheduled_date,
            'start_time' => $data['start_time'] ?? $event->start_time,
            'end_time' => $data['end_time'] ?? $event->end_time,
            'status' => $data['status'] ?? $event->status,
        ]);

        $event->save();

        return $event->refresh();
    }

    public function delete(ScheduledEvent $event): void
    {
        $event->delete();
    }
}
