<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_authenticated_user_can_complete_onboarding(): void
    {
        $user = User::factory()->create([
            'name' => 'Old Name',
            'timezone' => null,
            'onboarding_completed_at' => null,
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/planner/onboarding/complete', [
            'name' => 'Jane Planner',
            'timezone' => 'Asia/Manila',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Jane Planner')
            ->assertJsonPath('data.timezone', 'Asia/Manila')
            ->assertJsonPath('data.onboarding_completed_at', fn ($value) => is_string($value));

        $this->assertDatabaseHas('dp_users', [
            'id' => $user->id,
            'name' => 'Jane Planner',
            'timezone' => 'Asia/Manila',
        ]);

        $this->assertNotNull($user->fresh()->onboarding_completed_at);
    }

    public function test_completing_onboarding_is_idempotent(): void
    {
        $completedAt = now()->subDay()->startOfSecond();

        $user = User::factory()->create([
            'name' => 'Existing Name',
            'timezone' => 'UTC',
            'onboarding_completed_at' => $completedAt,
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/planner/onboarding/complete', [
            'name' => 'Replacement Name',
            'timezone' => 'Europe/London',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Existing Name')
            ->assertJsonPath('data.timezone', 'UTC');

        $user->refresh();

        $this->assertSame('Existing Name', $user->name);
        $this->assertSame('UTC', $user->timezone);
        $this->assertTrue($completedAt->equalTo($user->onboarding_completed_at));
    }

    public function test_onboarding_requires_valid_fields(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/planner/onboarding/complete', [
            'name' => '',
            'timezone' => 'Mars/Olympus',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'timezone']);
    }

    public function test_onboarding_cannot_change_the_role_or_owner(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/planner/onboarding/complete', [
            'name' => 'Jane Planner',
            'timezone' => 'UTC',
            'role' => 'admin',
            'user_id' => 999,
        ])->assertOk();

        $user->refresh();

        $this->assertSame(1, User::count());
        $this->assertSame('user', $user->role->value);
        $this->assertDatabaseMissing('dp_users', [
            'id' => 999,
            'name' => 'Jane Planner',
        ]);
    }

    public function test_guests_cannot_complete_onboarding(): void
    {
        $this->postJson('/api/v1/planner/onboarding/complete', [
            'name' => 'Guest User',
            'timezone' => 'UTC',
        ])->assertUnauthorized();
    }

    public function test_the_user_resource_exposes_onboarding_state(): void
    {
        $completedAt = now()->subMinute()->startOfSecond();

        $user = User::factory()->create([
            'timezone' => 'Asia/Manila',
            'onboarding_completed_at' => $completedAt,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.timezone', 'Asia/Manila')
            ->assertJsonPath('data.onboarding_completed_at', $completedAt->toIso8601String());
    }
}
