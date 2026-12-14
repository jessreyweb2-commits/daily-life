<?php

namespace App\Modules\WellBeing\Services;

use App\Models\User;
use App\Modules\WellBeing\Models\MoodEntry;
use App\Modules\WellBeing\Models\MoodReflection;
use Illuminate\Database\Eloquent\Collection;

class AdaptiveMoodQuestionService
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

    public function recommendedMood(User $user): string
    {
        $latest = MoodEntry::query()
            ->ownedBy($user)
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->first();

        return $latest?->mood ?? 'okay';
    }

    /**
     * @return Collection<int, MoodReflection>
     */
    public function listForUser(User $user, ?string $mood = null): Collection
    {
        return MoodReflection::query()
            ->ownedBy($user)
            ->when($mood !== null, fn ($query) => $query->where('mood', $mood))
            ->orderByDesc('id')
            ->limit(30)
            ->get();
    }

    public function generatePrompt(User $user, ?string $mood = null, ?string $answer = null): MoodReflection
    {
        $targetMood = $mood ?? $this->recommendedMood($user);
        $timeOfDay = $this->timeOfDay($user);

        /** @var list<string> $candidates */
        $candidates = config("wellbeing.adaptive_questions.{$targetMood}.{$timeOfDay}", [
            'What feels most important to pay attention to for your well-being right now?',
        ]);

        $priorCount = MoodReflection::query()
            ->ownedBy($user)
            ->where('mood', $targetMood)
            ->where('time_of_day', $timeOfDay)
            ->count();

        $question = $candidates[$priorCount % count($candidates)];
        $trimmedAnswer = $answer !== null ? trim($answer) : '';

        return MoodReflection::query()->create([
            'user_id' => $user->id,
            'mood' => $targetMood,
            'time_of_day' => $timeOfDay,
            'question' => $question,
            'answer' => $trimmedAnswer !== '' ? $trimmedAnswer : null,
            'answered_at' => $trimmedAnswer !== '' ? now() : null,
        ]);
    }

    public function updateAnswer(MoodReflection $reflection, ?string $answer): MoodReflection
    {
        $trimmed = $answer !== null ? trim($answer) : '';

        $reflection->answer = $trimmed !== '' ? $trimmed : null;
        $reflection->answered_at = $trimmed !== '' ? now() : null;
        $reflection->save();

        return $reflection->refresh();
    }

    public function delete(MoodReflection $reflection): void
    {
        $reflection->delete();
    }
}
