<?php

namespace App\Modules\TimeTools\Services;

use App\Models\User;
use App\Modules\TimeTools\Models\PomodoroSession;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PomodoroService
{
    /**
     * @return Collection<int, PomodoroSession>
     */
    public function listForUser(User $user): Collection
    {
        return PomodoroSession::query()
            ->ownedBy($user)
            ->orderByDesc('id')
            ->limit(20)
            ->get();
    }

    /**
     * @return array{completed_focus_sessions_today: int, completed_focus_minutes_today: int}
     */
    public function todaySummary(User $user): array
    {
        $timezone = $user->timezone ?? config('app.timezone');
        $start = now($timezone)->startOfDay()->utc();
        $end = now($timezone)->endOfDay()->utc();

        $completedToday = PomodoroSession::query()
            ->ownedBy($user)
            ->where('mode', 'focus')
            ->where('status', 'completed')
            ->whereBetween('completed_at', [$start, $end])
            ->get(['id', 'focus_minutes']);

        return [
            'completed_focus_sessions_today' => $completedToday->count(),
            'completed_focus_minutes_today' => (int) $completedToday->sum('focus_minutes'),
        ];
    }

    /**
     * @param  array{label: string, mode?: string, focus_minutes?: int, break_minutes?: int}  $data
     */
    public function start(User $user, array $data): PomodoroSession
    {
        $mode = $data['mode'] ?? 'focus';
        $focusMinutes = (int) ($data['focus_minutes'] ?? 25);
        $breakMinutes = (int) ($data['break_minutes'] ?? ($mode === 'long_break' ? 15 : 5));
        $durationSeconds = ($mode === 'focus' ? $focusMinutes : $breakMinutes) * 60;

        return DB::transaction(function () use ($user, $data, $mode, $focusMinutes, $breakMinutes, $durationSeconds): PomodoroSession {
            $this->pauseRunningForUser($user);

            return PomodoroSession::query()->create([
                'user_id' => $user->id,
                'label' => $data['label'],
                'mode' => $mode,
                'focus_minutes' => $focusMinutes,
                'break_minutes' => $breakMinutes,
                'status' => 'running',
                'remaining_seconds' => $durationSeconds,
                'started_at' => now(),
            ]);
        });
    }

    public function transition(User $user, PomodoroSession $session, string $action): PomodoroSession
    {
        return DB::transaction(function () use ($user, $session, $action): PomodoroSession {
            return match ($action) {
                'pause' => $this->pause($session),
                'resume' => $this->resume($user, $session),
                'complete' => $this->complete($session),
                'cancel' => $this->cancel($session),
                default => throw ValidationException::withMessages([
                    'action' => 'Unsupported timer action.',
                ]),
            };
        });
    }

    public function delete(PomodoroSession $session): void
    {
        $session->delete();
    }

    private function pauseRunningForUser(User $user, ?int $exceptId = null): void
    {
        $running = PomodoroSession::query()
            ->ownedBy($user)
            ->where('status', 'running')
            ->when($exceptId !== null, fn ($query) => $query->whereKeyNot($exceptId))
            ->get();

        foreach ($running as $item) {
            $this->applyPause($item);
        }
    }

    private function pause(PomodoroSession $session): PomodoroSession
    {
        if ($session->status !== 'running') {
            throw ValidationException::withMessages([
                'action' => 'Only a running session can be paused.',
            ]);
        }

        return $this->applyPause($session);
    }

    private function applyPause(PomodoroSession $session): PomodoroSession
    {
        $elapsed = $session->started_at !== null
            ? max(0, (int) $session->started_at->diffInSeconds(now()))
            : 0;

        $session->forceFill([
            'status' => 'paused',
            'remaining_seconds' => max(0, $session->remaining_seconds - $elapsed),
            'started_at' => null,
        ])->save();

        return $session->refresh();
    }

    private function resume(User $user, PomodoroSession $session): PomodoroSession
    {
        if ($session->status !== 'paused' || $session->remaining_seconds <= 0) {
            throw ValidationException::withMessages([
                'action' => 'Only a paused session with remaining time can be resumed.',
            ]);
        }

        $this->pauseRunningForUser($user, $session->id);

        $session->forceFill([
            'status' => 'running',
            'started_at' => now(),
        ])->save();

        return $session->refresh();
    }

    private function complete(PomodoroSession $session): PomodoroSession
    {
        if (! in_array($session->status, ['running', 'paused'], true)) {
            throw ValidationException::withMessages([
                'action' => 'Only an active session can be completed.',
            ]);
        }

        $session->forceFill([
            'status' => 'completed',
            'remaining_seconds' => 0,
            'started_at' => null,
            'completed_at' => now(),
        ])->save();

        return $session->refresh();
    }

    private function cancel(PomodoroSession $session): PomodoroSession
    {
        if (! in_array($session->status, ['running', 'paused'], true)) {
            throw ValidationException::withMessages([
                'action' => 'Only an active session can be cancelled.',
            ]);
        }

        $session->forceFill([
            'status' => 'cancelled',
            'started_at' => null,
        ])->save();

        return $session->refresh();
    }
}
