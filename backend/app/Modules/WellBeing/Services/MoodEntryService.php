<?php

namespace App\Modules\WellBeing\Services;

use App\Models\User;
use App\Modules\WellBeing\Models\MoodEntry;
use App\Modules\WellBeing\Support\WellBeingOptions;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class MoodEntryService
{
    public function todayDate(User $user): string
    {
        return now($user->timezone ?? config('app.timezone'))->toDateString();
    }

    /**
     * @param  array{date?: string|null, month?: string|null, mood?: string|null, with_notes?: bool}  $filters
     * @return array{entries: Collection<int, MoodEntry>, meta: array<string, mixed>}
     */
    public function listForUser(User $user, array $filters = []): array
    {
        $timezone = $user->timezone ?? config('app.timezone');
        $date = $filters['date'] ?? null;
        $month = $date ? null : ($filters['month'] ?? null);
        $mood = $filters['mood'] ?? null;
        $withNotes = (bool) ($filters['with_notes'] ?? false);

        $query = MoodEntry::query()
            ->ownedBy($user)
            ->orderByDesc('entry_date')
            ->orderByDesc('id');

        if ($date) {
            $query->where('entry_date', $date);
        } elseif ($month) {
            $monthStart = Carbon::createFromFormat('Y-m', $month, $timezone)->startOfMonth()->toDateString();
            $monthEnd = Carbon::createFromFormat('Y-m', $month, $timezone)->endOfMonth()->toDateString();
            $query->whereBetween('entry_date', [$monthStart, $monthEnd]);
        } else {
            $query->limit(30);
        }

        if ($mood) {
            $query->where('mood', $mood);
        }

        if ($withNotes) {
            $query->whereNotNull('notes')->where('notes', '!=', '');
        }

        $entries = $query->get();

        $moodCounts = [];
        foreach (WellBeingOptions::MOODS as $moodKey) {
            $moodCounts[$moodKey] = 0;
        }

        $scoreSum = 0;
        foreach ($entries as $entry) {
            $scoreSum += (int) $entry->mood_score;
            if (isset($moodCounts[$entry->mood])) {
                $moodCounts[$entry->mood]++;
            }
        }

        $latest = MoodEntry::query()
            ->ownedBy($user)
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->first();

        return [
            'entries' => $entries,
            'meta' => [
                'timezone' => $timezone,
                'today' => $this->todayDate($user),
                'date' => $date,
                'month' => $month,
                'count' => $entries->count(),
                'average_score' => $entries->isEmpty() ? null : round($scoreSum / $entries->count(), 2),
                'mood_counts' => $moodCounts,
                'latest_mood' => $latest?->mood,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): MoodEntry
    {
        $mood = (string) $data['mood'];

        return MoodEntry::query()->create([
            'user_id' => $user->id,
            'entry_date' => $data['entry_date'] ?? $this->todayDate($user),
            'mood' => $mood,
            'mood_score' => WellBeingOptions::MOOD_SCORES[$mood] ?? 3,
            'energy_level' => $data['energy_level'] ?? null,
            'stress_level' => $data['stress_level'] ?? null,
            'tags' => $this->normalizeTags($data['tags'] ?? null),
            'notes' => $this->nullableTrim($data['notes'] ?? null),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(MoodEntry $entry, array $data): MoodEntry
    {
        $mood = $data['mood'] ?? $entry->mood;

        $entry->fill([
            'entry_date' => $data['entry_date'] ?? $entry->entry_date,
            'mood' => $mood,
            'mood_score' => WellBeingOptions::MOOD_SCORES[$mood] ?? $entry->mood_score,
            'energy_level' => array_key_exists('energy_level', $data) ? $data['energy_level'] : $entry->energy_level,
            'stress_level' => array_key_exists('stress_level', $data) ? $data['stress_level'] : $entry->stress_level,
            'tags' => array_key_exists('tags', $data) ? $this->normalizeTags($data['tags']) : $entry->tags,
            'notes' => array_key_exists('notes', $data) ? $this->nullableTrim($data['notes']) : $entry->notes,
        ]);

        $entry->save();

        return $entry->refresh();
    }

    public function updateNotes(MoodEntry $entry, ?string $notes): MoodEntry
    {
        $entry->notes = $this->nullableTrim($notes);
        $entry->save();

        return $entry->refresh();
    }

    public function delete(MoodEntry $entry): void
    {
        $entry->delete();
    }

    private function nullableTrim(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * @param  array<int, string>|null  $tags
     * @return list<string>|null
     */
    private function normalizeTags(?array $tags): ?array
    {
        if ($tags === null) {
            return null;
        }

        $clean = [];
        foreach ($tags as $tag) {
            $trimmed = strtolower(trim((string) $tag));
            if ($trimmed !== '' && ! in_array($trimmed, $clean, true)) {
                $clean[] = $trimmed;
            }
        }

        return $clean;
    }
}
