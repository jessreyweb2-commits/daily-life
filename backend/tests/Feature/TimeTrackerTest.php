<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TimeTrackerTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_log_list_update_and_delete_time_entries_with_daily_total(): void
    {
        $this->travelTo(Carbon::parse('2026-12-13 16:30:00', 'UTC'));

        $user = $this->onboardedUser(['timezone' => 'Asia/Manila']);
        Sanctum::actingAs($user);

        $first = $this->postJson('/api/v1/planner/time-entries', [
            'title' => 'Deep work sprint',
            'minutes' => 45,
        ])
            ->assertCreated()
            ->assertJsonPath('data.entry_date', '2026-12-14')
            ->assertJsonPath('data.minutes', 45)
            ->json('data');

        $second = $this->postJson('/api/v1/planner/time-entries', [
            'title' => 'Code review',
            'minutes' => 30,
        ])->assertCreated()->json('data');

        // Different date entry should not affect today's list/total.
        $this->postJson('/api/v1/planner/time-entries', [
            'title' => 'Yesterday wrap-up',
            'entry_date' => '2026-12-13',
            'minutes' => 25,
        ])->assertCreated();

        $this->getJson('/api/v1/planner/time-entries')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $second['id'])
            ->assertJsonPath('meta.date', '2026-12-14')
            ->assertJsonPath('meta.total_minutes', 75);

        $this->patchJson("/api/v1/planner/time-entries/{$first['id']}", [
            'title' => 'Deep work sprint (extended)',
            'minutes' => 60,
        ])
            ->assertOk()
            ->assertJsonPath('data.minutes', 60);

        $this->getJson('/api/v1/planner/time-entries?date=2026-12-14')
            ->assertOk()
            ->assertJsonPath('meta.total_minutes', 90);

        $this->deleteJson("/api/v1/planner/time-entries/{$second['id']}")
            ->assertNoContent();

        $this->getJson('/api/v1/planner/time-entries')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total_minutes', 60);
    }

    public function test_time_entries_are_isolated_per_user_and_forbidden_for_admins_and_guests(): void
    {
        $owner = $this->onboardedUser(['timezone' => 'UTC']);
        $other = $this->onboardedUser(['timezone' => 'UTC']);

        Sanctum::actingAs($owner);
        $entryId = $this->postJson('/api/v1/planner/time-entries', [
            'title' => 'Private study',
            'minutes' => 50,
        ])->assertCreated()->json('data.id');

        Sanctum::actingAs($other);
        $this->getJson('/api/v1/planner/time-entries')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total_minutes', 0);
        $this->patchJson("/api/v1/planner/time-entries/{$entryId}", ['minutes' => 10])->assertForbidden();
        $this->deleteJson("/api/v1/planner/time-entries/{$entryId}")->assertForbidden();

        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $this->getJson('/api/v1/planner/time-entries')->assertForbidden();
        $this->postJson('/api/v1/planner/time-entries', ['title' => 'Admin', 'minutes' => 10])->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/planner/time-entries')->assertUnauthorized();
    }

    public function test_time_entries_validate_inputs(): void
    {
        $user = $this->onboardedUser(['timezone' => 'UTC']);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/planner/time-entries', [
            'title' => '',
            'entry_date' => 'invalid',
            'minutes' => 0,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'entry_date', 'minutes']);

        $this->postJson('/api/v1/planner/time-entries', [
            'title' => 'Too long',
            'minutes' => 1441,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['minutes']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function onboardedUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'user',
            'timezone' => 'UTC',
            'onboarding_completed_at' => now(),
        ], $attributes));
    }
}
