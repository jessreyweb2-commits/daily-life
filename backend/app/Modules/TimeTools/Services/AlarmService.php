<?php

namespace App\Modules\TimeTools\Services;

use App\Models\User;
use App\Modules\TimeTools\Models\Alarm;
use Illuminate\Database\Eloquent\Collection;

class AlarmService
{
    private const WEEKDAYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];

    /**
     * @return Collection<int, Alarm>
     */
    public function listForUser(User $user): Collection
    {
        return Alarm::query()
            ->ownedBy($user)
            ->orderBy('alarm_time')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array{label: string, alarm_time: string, days_of_week?: array<int, string>|null, enabled?: bool}  $data
     */
    public function create(User $user, array $data): Alarm
    {
        return Alarm::query()->create([
            'user_id' => $user->id,
            'label' => $data['label'],
            'alarm_time' => $data['alarm_time'],
            'days_of_week' => $this->normalizeDays($data['days_of_week'] ?? []),
            'enabled' => $data['enabled'] ?? true,
        ]);
    }

    /**
     * @param  array{label?: string, alarm_time?: string, days_of_week?: array<int, string>|null, enabled?: bool}  $data
     */
    public function update(Alarm $alarm, array $data): Alarm
    {
        $alarm->fill([
            'label' => $data['label'] ?? $alarm->label,
            'alarm_time' => $data['alarm_time'] ?? $alarm->alarm_time,
            'days_of_week' => array_key_exists('days_of_week', $data)
                ? $this->normalizeDays($data['days_of_week'] ?? [])
                : $alarm->days_of_week,
            'enabled' => array_key_exists('enabled', $data) ? $data['enabled'] : $alarm->enabled,
        ]);

        $alarm->save();

        return $alarm->refresh();
    }

    public function delete(Alarm $alarm): void
    {
        $alarm->delete();
    }

    /**
     * @param  array<int, string>  $days
     * @return list<string>
     */
    private function normalizeDays(array $days): array
    {
        $unique = array_unique($days);

        return array_values(array_filter(
            self::WEEKDAYS,
            fn (string $day): bool => in_array($day, $unique, true),
        ));
    }
}
