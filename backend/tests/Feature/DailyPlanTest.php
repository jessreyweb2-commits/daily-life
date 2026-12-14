<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DailyPlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_authenticated_user_receives_an_automatic_plan_for_their_local_date(): void
    {
        $this->travelTo(Carbon::parse('2026-12-13 16:30:00', 'UTC'));

        $user = $this->onboardedUser([
            'timezone' => 'Asia/Manila',
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/planner/daily-plan/today')
            ->assertOk()
            ->assertJsonPath('data.date', '2026-12-14')
            ->assertJsonPath('data.timezone', 'Asia/Manila')
            ->assertJsonCount(9, 'data.items')
            ->assertJsonPath('data.items.0.title', 'Morning kickoff')
            ->assertJsonPath('data.items.0.start_time', '08:00')
            ->assertJsonPath('data.items.8.title', 'Daily review')
            ->assertJsonPath('data.items.8.category', 'review');

        $this->assertDatabaseHas('dp_daily_plans', [
            'user_id' => $user->id,
            'plan_date' => '2026-12-14',
            'timezone' => 'Asia/Manila',
        ]);

        $this->assertDatabaseCount('dp_daily_plan_items', 9);
    }

    public function test_requesting_the_plan_again_does_not_duplicate_it(): void
    {
        $user = $this->onboardedUser(['timezone' => 'UTC']);
        Sanctum::actingAs($user);

        $firstId = $this->getJson('/api/v1/planner/daily-plan/today')
            ->assertOk()
            ->json('data.id');

        $this->getJson('/api/v1/planner/daily-plan/today')
            ->assertOk()
            ->assertJsonPath('data.id', $firstId)
            ->assertJsonCount(9, 'data.items');

        $this->assertDatabaseCount('dp_daily_plans', 1);
        $this->assertDatabaseCount('dp_daily_plan_items', 9);
    }

    public function test_each_user_gets_their_own_plan(): void
    {
        $first = $this->onboardedUser(['timezone' => 'UTC']);
        $second = $this->onboardedUser(['timezone' => 'UTC']);

        Sanctum::actingAs($first);
        $firstPlanId = $this->getJson('/api/v1/planner/daily-plan/today')
            ->assertOk()
            ->json('data.id');

        Sanctum::actingAs($second);
        $secondPlanId = $this->getJson('/api/v1/planner/daily-plan/today')
            ->assertOk()
            ->json('data.id');

        $this->assertNotSame($firstPlanId, $secondPlanId);
        $this->assertDatabaseCount('dp_daily_plans', 2);
        $this->assertDatabaseHas('dp_daily_plans', ['id' => $firstPlanId, 'user_id' => $first->id]);
        $this->assertDatabaseHas('dp_daily_plans', ['id' => $secondPlanId, 'user_id' => $second->id]);
    }

    public function test_a_new_local_day_generates_a_new_plan(): void
    {
        $user = $this->onboardedUser(['timezone' => 'UTC']);
        Sanctum::actingAs($user);

        $this->travelTo(Carbon::parse('2026-12-13 09:00:00', 'UTC'));
        $firstPlanId = $this->getJson('/api/v1/planner/daily-plan/today')
            ->assertOk()
            ->assertJsonPath('data.date', '2026-12-13')
            ->json('data.id');

        $this->travelTo(Carbon::parse('2026-12-14 08:00:00', 'UTC'));
        $this->getJson('/api/v1/planner/daily-plan/today')
            ->assertOk()
            ->assertJsonPath('data.date', '2026-12-14')
            ->assertJsonPath('data.id', fn ($value) => $value !== $firstPlanId);

        $this->assertDatabaseCount('dp_daily_plans', 2);
        $this->assertDatabaseCount('dp_daily_plan_items', 18);
    }

    public function test_a_user_who_has_not_finished_onboarding_is_asked_to_complete_it(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
            'timezone' => 'UTC',
            'onboarding_completed_at' => null,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/planner/daily-plan/today')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['timezone']);
    }

    public function test_guests_cannot_open_a_daily_plan(): void
    {
        $this->getJson('/api/v1/planner/daily-plan/today')
            ->assertUnauthorized();
    }

    public function test_administrators_cannot_generate_a_personal_daily_plan(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $this->getJson('/api/v1/planner/daily-plan/today')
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
