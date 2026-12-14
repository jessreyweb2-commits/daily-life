<?php

namespace App\Modules\Motivation\Services;

use App\Models\User;
use App\Modules\Motivation\Models\DailyAffirmation;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class DailyAffirmationService
{
    public function forToday(User $user): DailyAffirmation
    {
        $timezone = $user->timezone ?? config('app.timezone');
        $localDate = now($timezone)->toDateString();

        return DB::transaction(function () use ($user, $timezone, $localDate): DailyAffirmation {
            $existing = DailyAffirmation::query()
                ->ownedBy($user)
                ->where('affirmation_date', $localDate)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            /** @var list<array{theme: string, text: string}> $pool */
            $pool = config('motivation.daily_affirmations', []);
            $index = count($pool) > 0 ? abs(crc32($user->id.'|'.$localDate)) % count($pool) : 0;
            $selected = $pool[$index] ?? [
                'theme' => 'clarity',
                'text' => 'I move through today with clarity and calm focus.',
            ];

            return DailyAffirmation::query()->create([
                'user_id' => $user->id,
                'affirmation_date' => $localDate,
                'timezone' => $timezone,
                'text' => $selected['text'],
                'theme' => $selected['theme'],
            ]);
        });
    }

    /**
     * @return Collection<int, DailyAffirmation>
     */
    public function history(User $user, bool $favoritesOnly = false): Collection
    {
        return DailyAffirmation::query()
            ->ownedBy($user)
            ->when($favoritesOnly, fn ($query) => $query->where('is_favorite', true))
            ->orderByDesc('affirmation_date')
            ->limit(20)
            ->get();
    }

    /**
     * @param  array{acknowledged?: bool, is_favorite?: bool}  $data
     */
    public function update(DailyAffirmation $affirmation, array $data): DailyAffirmation
    {
        if (array_key_exists('acknowledged', $data)) {
            $affirmation->acknowledged_at = $data['acknowledged']
                ? ($affirmation->acknowledged_at ?? now())
                : null;
        }

        if (array_key_exists('is_favorite', $data)) {
            $affirmation->is_favorite = $data['is_favorite'];
        }

        $affirmation->save();

        return $affirmation->refresh();
    }
}
