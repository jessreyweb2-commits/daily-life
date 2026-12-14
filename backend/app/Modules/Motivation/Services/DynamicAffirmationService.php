<?php

namespace App\Modules\Motivation\Services;

use App\Models\User;
use App\Modules\Motivation\Models\DynamicAffirmation;
use Illuminate\Database\Eloquent\Collection;

class DynamicAffirmationService
{
    public function timeOfDay(User $user): string
    {
        $hour = now($user->timezone ?? config('app.timezone'))->hour;

        if ($hour >= 5 && $hour < 12) {
            return 'morning';
        }

        if ($hour >= 12 && $hour < 18) {
            return 'afternoon';
        }

        return 'evening';
    }

    /**
     * @return Collection<int, DynamicAffirmation>
     */
    public function listForUser(User $user, ?string $context = null, bool $favoritesOnly = false): Collection
    {
        return DynamicAffirmation::query()
            ->ownedBy($user)
            ->when($context !== null, fn ($query) => $query->where('context', $context))
            ->when($favoritesOnly, fn ($query) => $query->where('is_favorite', true))
            ->orderByDesc('id')
            ->limit(30)
            ->get();
    }

    public function generate(User $user, string $context, ?string $customCue = null): DynamicAffirmation
    {
        $timeOfDay = $this->timeOfDay($user);

        /** @var list<string> $candidates */
        $candidates = config("motivation.dynamic_affirmations.{$context}.{$timeOfDay}", [
            'I give steady attention to what matters right now.',
        ]);

        $recentCount = DynamicAffirmation::query()
            ->ownedBy($user)
            ->where('context', $context)
            ->where('time_of_day', $timeOfDay)
            ->where('is_custom', false)
            ->count();

        $baseText = $candidates[$recentCount % count($candidates)];
        $cue = $customCue !== null ? trim($customCue) : '';
        $text = $cue !== '' ? "{$baseText} Today's anchor: {$cue}." : $baseText;

        return DynamicAffirmation::query()->create([
            'user_id' => $user->id,
            'context' => $context,
            'time_of_day' => $timeOfDay,
            'text' => $text,
            'custom_cue' => $cue !== '' ? $cue : null,
            'is_custom' => false,
            'is_favorite' => false,
        ]);
    }

    /**
     * @param  array{context: string, text: string, custom_cue?: string|null}  $data
     */
    public function createCustom(User $user, array $data): DynamicAffirmation
    {
        $cue = isset($data['custom_cue']) ? trim((string) $data['custom_cue']) : '';

        return DynamicAffirmation::query()->create([
            'user_id' => $user->id,
            'context' => $data['context'],
            'time_of_day' => $this->timeOfDay($user),
            'text' => $data['text'],
            'custom_cue' => $cue !== '' ? $cue : null,
            'is_custom' => true,
            'is_favorite' => false,
        ]);
    }

    /**
     * @param  array{context?: string, text?: string, custom_cue?: string|null, is_favorite?: bool}  $data
     */
    public function update(DynamicAffirmation $affirmation, array $data): DynamicAffirmation
    {
        $affirmation->fill([
            'context' => $data['context'] ?? $affirmation->context,
            'text' => $data['text'] ?? $affirmation->text,
            'custom_cue' => array_key_exists('custom_cue', $data)
                ? ($data['custom_cue'] !== null && trim($data['custom_cue']) !== '' ? trim($data['custom_cue']) : null)
                : $affirmation->custom_cue,
            'is_favorite' => array_key_exists('is_favorite', $data)
                ? $data['is_favorite']
                : $affirmation->is_favorite,
        ]);

        $affirmation->save();

        return $affirmation->refresh();
    }

    public function delete(DynamicAffirmation $affirmation): void
    {
        $affirmation->delete();
    }
}
