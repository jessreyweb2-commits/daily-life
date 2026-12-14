<?php

namespace App\Modules\Motivation\Services;

use App\Models\User;
use App\Modules\Motivation\Models\DailyQuote;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class DailyQuoteService
{
    public function forToday(User $user): DailyQuote
    {
        $timezone = $user->timezone ?? config('app.timezone');
        $localDate = now($timezone)->toDateString();

        return DB::transaction(function () use ($user, $timezone, $localDate): DailyQuote {
            $existing = DailyQuote::query()
                ->ownedBy($user)
                ->where('quote_date', $localDate)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            /** @var list<array{quote: string, author: string, category: string}> $pool */
            $pool = config('motivation.daily_quotes', []);
            $index = count($pool) > 0 ? abs(crc32('quote|'.$user->id.'|'.$localDate)) % count($pool) : 0;
            $selected = $pool[$index] ?? [
                'quote' => 'The secret of getting ahead is getting started.',
                'author' => 'Mark Twain',
                'category' => 'action',
            ];

            return DailyQuote::query()->create([
                'user_id' => $user->id,
                'quote_date' => $localDate,
                'timezone' => $timezone,
                'quote' => $selected['quote'],
                'author' => $selected['author'],
                'category' => $selected['category'],
            ]);
        });
    }

    /**
     * @return Collection<int, DailyQuote>
     */
    public function history(User $user, bool $favoritesOnly = false): Collection
    {
        return DailyQuote::query()
            ->ownedBy($user)
            ->when($favoritesOnly, fn ($query) => $query->where('is_favorite', true))
            ->orderByDesc('quote_date')
            ->limit(20)
            ->get();
    }

    /**
     * @param  array{is_favorite: bool}  $data
     */
    public function update(DailyQuote $quote, array $data): DailyQuote
    {
        $quote->forceFill(['is_favorite' => $data['is_favorite']])->save();

        return $quote->refresh();
    }
}
