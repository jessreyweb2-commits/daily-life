<?php

namespace App\Modules\WellBeing\Services;

use App\Models\User;
use App\Modules\WellBeing\Models\WellBeingCheckIn;
use App\Modules\WellBeing\Support\WellBeingOptions;
use Illuminate\Database\Eloquent\Collection;

class WellBeingCheckInService
{
    /**
     * @return Collection<int, WellBeingCheckIn>
     */
    public function listForUser(User $user): Collection
    {
        return WellBeingCheckIn::query()
            ->ownedBy($user)
            ->orderBy('check_in_time')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): WellBeingCheckIn
    {
        return WellBeingCheckIn::query()->create([
            'user_id' => $user->id,
            'title' => trim((string) $data['title']),
            'check_in_time' => $data['check_in_time'],
            'days_of_week' => $this->normalizeDays($data['days_of_week'] ?? []),
            'prompt_note' => $this->nullableTrim($data['prompt_note'] ?? null),
            'enabled' => $data['enabled'] ?? true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(WellBeingCheckIn $checkIn, array $data): WellBeingCheckIn
    {
        $checkIn->fill([
            'title' => array_key_exists('title', $data) ? trim((string) $data['title']) : $checkIn->title,
            'check_in_time' => $data['check_in_time'] ?? $checkIn->check_in_time,
            'days_of_week' => array_key_exists('days_of_week', $data)
                ? $this->normalizeDays($data['days_of_week'] ?? [])
                : $checkIn->days_of_week,
            'prompt_note' => array_key_exists('prompt_note', $data)
                ? $this->nullableTrim($data['prompt_note'])
                : $checkIn->prompt_note,
            'enabled' => array_key_exists('enabled', $data) ? (bool) $data['enabled'] : $checkIn->enabled,
        ]);

        if (! empty($data['mark_completed'])) {
            $checkIn->last_checked_in_at = now();
        }

        $checkIn->save();

        return $checkIn->refresh();
    }

    public function delete(WellBeingCheckIn $checkIn): void
    {
        $checkIn->delete();
    }

    /**
     * @param  array<int, string>|null  $days
     * @return list<string>
     */
    private function normalizeDays(?array $days): array
    {
        if (! $days) {
            return [];
        }

        $set = array_flip($days);

        return array_values(array_filter(
            WellBeingOptions::WEEKDAYS,
            static fn (string $day) => isset($set[$day]),
        ));
    }

    private function nullableTrim(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
