<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SchedulerTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_schedule_list_filter_update_and_delete_events(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 08:00:00', 'UTC'));

        $user = $this->onboardedUser();
        Sanctum::actingAs($user);

        // Past event should not appear in default upcoming listing.
        $this->postJson('/api/v1/time-tools/scheduler', [
            'title' => 'Past review',
            'scheduled_date' => '2026-12-13',
            'start_time' => '14:00',
            'end_time' => '15:00',
        ])->assertCreated();

        $future = $this->postJson('/api/v1/time-tools/scheduler', [
            'title' => 'Sprint planning',
            'notes' => 'Bring roadmap draft.',
            'scheduled_date' => '2026-12-16',
            'start_time' => '10:00',
            'end_time' => '11:30',
        ])->assertCreated()->json('data');

        $today = $this->postJson('/api/v1/time-tools/scheduler', [
            'title' => 'Design sync',
            'scheduled_date' => '2026-12-14',
            'start_time' => '13:00',
            'end_time' => '13:45',
        ])->assertCreated()->json('data');

        $this->getJson('/api/v1/time-tools/scheduler')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $today['id'])
            ->assertJsonPath('data.1.id', $future['id']);

        $this->getJson('/api/v1/time-tools/scheduler?date=2026-12-16')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $future['id']);

        $this->patchJson("/api/v1/time-tools/scheduler/{$today['id']}", [
            'status' => 'completed',
            'end_time' => '14:00',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.end_time', '14:00');

        $this->deleteJson("/api/v1/time-tools/scheduler/{$future['id']}")
            ->assertNoContent();

        $this->assertDatabaseMissing('dp_scheduled_events', ['id' => $future['id']]);
    }

    public function test_scheduler_validates_dates_and_time_ordering_on_create_and_partial_update(): void
    {
        $user = $this->onboardedUser();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/time-tools/scheduler', [
            'title' => '',
            'scheduled_date' => 'invalid-date',
            'start_time' => '14:00',
            'end_time' => '13:00',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'scheduled_date', 'end_time']);

        $eventId = $this->postJson('/api/v1/time-tools/scheduler', [
            'title' => 'Check-in',
            'scheduled_date' => '2026-12-15',
            'start_time' => '10:00',
            'end_time' => '11:00',
        ])->assertCreated()->json('data.id');

        // Partial PATCH changing only end_time to before existing start_time must fail.
        $this->patchJson("/api/v1/time-tools/scheduler/{$eventId}", [
            'end_time' => '09:30',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['end_time']);
    }

    public function test_scheduler_events_are_isolated_per_user_and_forbidden_for_admins_and_guests(): void
    {
        $owner = $this->onboardedUser();
        $other = $this->onboardedUser();

        Sanctum::actingAs($owner);
        $eventId = $this->postJson('/api/v1/time-tools/scheduler', [
            'title' => 'Private meeting',
            'scheduled_date' => '2026-12-15',
            'start_time' => '09:00',
            'end_time' => '09:30',
        ])->assertCreated()->json('data.id');

        Sanctum::actingAs($other);
        $this->getJson('/api/v1/time-tools/scheduler')->assertOk()->assertJsonCount(0, 'data');
        $this->patchJson("/api/v1/time-tools/scheduler/{$eventId}", ['status' => 'cancelled'])->assertForbidden();
        $this->deleteJson("/api/v1/time-tools/scheduler/{$eventId}")->assertForbidden();

        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $this->getJson('/api/v1/time-tools/scheduler')->assertForbidden();
        $this->postJson('/api/v1/time-tools/scheduler', [
            'title' => 'Admin event',
            'scheduled_date' => '2026-12-15',
            'start_time' => '09:00',
            'end_time' => '09:30',
        ])->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/time-tools/scheduler')->assertUnauthorized();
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
