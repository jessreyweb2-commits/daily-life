<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PersonalizedScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_add_a_block_to_todays_plan_and_it_sorts_by_start_time(): void
    {
        $this->travelTo(Carbon::parse('2026-12-13 08:00:00', 'UTC'));

        $user = $this->onboardedUser(['timezone' => 'UTC']);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/planner/daily-plan/today/items', [
            'title' => 'Early stretching',
            'description' => 'Quick warm-up before kickoff.',
            'category' => 'routine',
            'start_time' => '07:00',
            'end_time' => '07:30',
        ]);

        $response->assertOk()
            ->assertJsonCount(10, 'data.items')
            ->assertJsonPath('data.items.0.title', 'Early stretching')
            ->assertJsonPath('data.items.0.start_time', '07:00')
            ->assertJsonPath('data.items.0.position', 0)
            ->assertJsonPath('data.items.1.title', 'Morning kickoff')
            ->assertJsonPath('data.items.1.position', 1);

        $this->assertNotNull($response->json('data.personalized_at'));
    }

    public function test_a_user_can_update_and_delete_a_block_on_their_plan(): void
    {
        $user = $this->onboardedUser(['timezone' => 'UTC']);
        Sanctum::actingAs($user);

        $plan = $this->getJson('/api/v1/planner/daily-plan/today')->assertOk();
        $firstItemId = $plan->json('data.items.0.id');

        $this->putJson("/api/v1/planner/daily-plan/today/items/{$firstItemId}", [
            'title' => 'Evening wind-down',
            'description' => 'Moved to end of day.',
            'category' => 'review',
            'start_time' => '18:00',
            'end_time' => '18:30',
        ])
            ->assertOk()
            ->assertJsonCount(9, 'data.items')
            ->assertJsonPath('data.items.8.title', 'Evening wind-down')
            ->assertJsonPath('data.items.8.position', 8);

        $this->deleteJson("/api/v1/planner/daily-plan/today/items/{$firstItemId}")
            ->assertOk()
            ->assertJsonCount(8, 'data.items');

        $this->assertDatabaseMissing('dp_daily_plan_items', ['id' => $firstItemId]);
    }

    public function test_a_user_cannot_modify_another_users_plan_item(): void
    {
        $owner = $this->onboardedUser(['timezone' => 'UTC']);
        $other = $this->onboardedUser(['timezone' => 'UTC']);

        Sanctum::actingAs($owner);
        $ownerItemId = $this->getJson('/api/v1/planner/daily-plan/today')
            ->assertOk()
            ->json('data.items.0.id');

        Sanctum::actingAs($other);

        $this->patchJson("/api/v1/planner/daily-plan/today/items/{$ownerItemId}", [
            'title' => 'Tampered',
            'category' => 'focus',
            'start_time' => '09:00',
            'end_time' => '10:00',
        ])->assertNotFound();

        $this->deleteJson("/api/v1/planner/daily-plan/today/items/{$ownerItemId}")
            ->assertNotFound();

        $this->assertDatabaseHas('dp_daily_plan_items', [
            'id' => $ownerItemId,
            'title' => 'Morning kickoff',
        ]);
    }

    public function test_schedule_blocks_validate_times_and_categories(): void
    {
        $user = $this->onboardedUser(['timezone' => 'UTC']);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/planner/daily-plan/today/items', [
            'title' => '',
            'category' => 'invalid',
            'start_time' => '10:00',
            'end_time' => '09:00',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'category', 'end_time']);
    }

    public function test_guests_and_administrators_cannot_personalize_schedules(): void
    {
        $payload = [
            'title' => 'Focus block',
            'category' => 'focus',
            'start_time' => '09:00',
            'end_time' => '10:00',
        ];

        $this->postJson('/api/v1/planner/daily-plan/today/items', $payload)
            ->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $this->postJson('/api/v1/planner/daily-plan/today/items', $payload)
            ->assertForbidden();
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
