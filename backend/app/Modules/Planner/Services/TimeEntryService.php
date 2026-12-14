<?php

namespace App\Modules\Planner\Services;

use App\Models\User;
use App\Modules\Planner\Models\TimeEntry;
use Illuminate\Database\Eloquent\Collection;

class TimeEntryService
{
    public function todayDate(User $user): string
    {
        return now($user->timezone ?? config('app.timezone'))->toDateString();
    }

    public function resolveDate(User $user, ?string $date = null): string
    {
        return $date ?? $this->todayDate($user);
    }

    /**
     * @return Collection<int, TimeEntry>
     */
    public function listForDate(User $user, ?string $date = null): Collection
    {
        return TimeEntry::query()
            ->ownedBy($user)
            ->where('entry_date', $this->resolveDate($user, $date))
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @param  array{title: string, entry_date?: string|null, minutes: int}  $data
     */
    public function create(User $user, array $data): TimeEntry
    {
        return TimeEntry::query()->create([
            'user_id' => $user->id,
            'title' => $data['title'],
            'entry_date' => $data['entry_date'] ?? $this->todayDate($user),
            'minutes' => $data['minutes'],
        ]);
    }

    /**
     * @param  array{title?: string, entry_date?: string, minutes?: int}  $data
     */
    public function update(TimeEntry $entry, array $data): TimeEntry
    {
        $entry->fill([
            'title' => $data['title'] ?? $entry->title,
            'entry_date' => $data['entry_date'] ?? $entry->entry_date,
            'minutes' => $data['minutes'] ?? $entry->minutes,
        ]);

        $entry->save();

        return $entry->refresh();
    }

    public function delete(TimeEntry $entry): void
    {
        $entry->delete();
    }
}
