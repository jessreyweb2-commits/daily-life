<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PomodoroTimerTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_start_pause_resume_and_complete_a_pomodoro_session(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 09:00:00', 'UTC'));

        $user = $this->onboardedUser();
        Sanctum::actingAs($user);

        $sessionId = $this->postJson('/api/v1/time-tools/pomodoro/sessions', [
            'label' => 'Write API tests',
            'mode' => 'focus',
            'focus_minutes' => 25,
            'break_minutes' => 5,
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'running')
            ->assertJsonPath('data.remaining_seconds', 1500)
            ->json('data.id');

        // Advance 2 minutes and verify effective remaining time and pause snapshot.
        $this->travelTo(Carbon::parse('2026-12-14 09:02:00', 'UTC'));

        $this->patchJson("/api/v1/time-tools/pomodoro/sessions/{$sessionId}", [
            'action' => 'pause',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'paused')
            ->assertJsonPath('data.remaining_seconds', 1380);

        $this->patchJson("/api/v1/time-tools/pomodoro/sessions/{$sessionId}", [
            'action' => 'resume',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'running')
            ->assertJsonPath('data.remaining_seconds', 1380);

        $this->patchJson("/api/v1/time-tools/pomodoro/sessions/{$sessionId}", [
            'action' => 'complete',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.remaining_seconds', 0);

        $this->getJson('/api/v1/time-tools/pomodoro/sessions')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.completed_focus_sessions_today', 1)
            ->assertJsonPath('meta.completed_focus_minutes_today', 25);
    }

    public function test_starting_a_new_session_auto_pauses_an_active_one_and_supports_cancel_and_delete(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00', 'UTC'));

        $user = $this->onboardedUser();
        Sanctum::actingAs($user);

        $firstId = $this->postJson('/api/v1/time-tools/pomodoro/sessions', [
            'label' => 'First focus',
        ])->assertCreated()->json('data.id');

        $this->travelTo(Carbon::parse('2026-12-14 10:01:00', 'UTC'));

        $secondId = $this->postJson('/api/v1/time-tools/pomodoro/sessions', [
            'label' => 'Short break',
            'mode' => 'short_break',
            'break_minutes' => 5,
        ])
            ->assertCreated()
            ->assertJsonPath('data.remaining_seconds', 300)
            ->json('data.id');

        $this->assertDatabaseHas('dp_pomodoro_sessions', [
            'id' => $firstId,
            'status' => 'paused',
            'remaining_seconds' => 1440,
        ]);

        $this->patchJson("/api/v1/time-tools/pomodoro/sessions/{$secondId}", [
            'action' => 'cancel',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        // Completed/cancelled sessions cannot be resumed.
        $this->patchJson("/api/v1/time-tools/pomodoro/sessions/{$secondId}", [
            'action' => 'resume',
        ])->assertUnprocessable();

        $this->deleteJson("/api/v1/time-tools/pomodoro/sessions/{$firstId}")
            ->assertNoContent();
    }

    public function test_pomodoro_sessions_are_isolated_per_user_and_forbidden_for_admins_and_guests(): void
    {
        $owner = $this->onboardedUser();
        $other = $this->onboardedUser();

        Sanctum::actingAs($owner);
        $sessionId = $this->postJson('/api/v1/time-tools/pomodoro/sessions', [
            'label' => 'Owner focus',
        ])->assertCreated()->json('data.id');

        Sanctum::actingAs($other);
        $this->getJson('/api/v1/time-tools/pomodoro/sessions')->assertOk()->assertJsonCount(0, 'data');
        $this->patchJson("/api/v1/time-tools/pomodoro/sessions/{$sessionId}", ['action' => 'pause'])->assertForbidden();
        $this->deleteJson("/api/v1/time-tools/pomodoro/sessions/{$sessionId}")->assertForbidden();

        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $this->getJson('/api/v1/time-tools/pomodoro/sessions')->assertForbidden();
        $this->postJson('/api/v1/time-tools/pomodoro/sessions', ['label' => 'Admin'])->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/time-tools/pomodoro/sessions')->assertUnauthorized();
    }

    private function onboardedUser(): User
    {
        return User::factory()->create([
            'role' => 'user',
            'timezone' => 'UTC',
            'onboarding_completed_at' => now(),
        ]);
    }
}
