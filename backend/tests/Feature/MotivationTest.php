<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MotivationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_receives_one_deterministic_daily_affirmation_per_local_date_and_can_acknowledge_or_favorite_it(): void
    {
        $this->travelTo(Carbon::parse('2026-12-13 16:30:00', 'UTC'));

        $user = $this->onboardedUser(['timezone' => 'Asia/Manila']);
        Sanctum::actingAs($user);

        $first = $this->getJson('/api/v1/motivation/affirmations/today')
            ->assertOk()
            ->assertJsonPath('data.date', '2026-12-14')
            ->assertJsonPath('data.timezone', 'Asia/Manila')
            ->assertJsonPath('data.acknowledged', false)
            ->assertJsonPath('data.is_favorite', false)
            ->json('data');

        // Repeat call returns the same daily affirmation without duplicating rows.
        $this->getJson('/api/v1/motivation/affirmations/today')
            ->assertOk()
            ->assertJsonPath('data.id', $first['id']);

        $this->assertDatabaseCount('dp_daily_affirmations', 1);

        $this->patchJson("/api/v1/motivation/affirmations/{$first['id']}", [
            'acknowledged' => true,
            'is_favorite' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.acknowledged', true)
            ->assertJsonPath('data.is_favorite', true);

        $this->getJson('/api/v1/motivation/affirmations?favorites=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $first['id']);
    }

    public function test_a_user_can_generate_context_adaptive_and_custom_dynamic_affirmations(): void
    {
        // 15:00 in Asia/Manila (07:00 UTC) -> afternoon.
        $this->travelTo(Carbon::parse('2026-12-14 07:00:00', 'UTC'));

        $user = $this->onboardedUser(['timezone' => 'Asia/Manila']);
        Sanctum::actingAs($user);

        $firstGenerated = $this->postJson('/api/v1/motivation/dynamic-affirmations/generate', [
            'context' => 'focus',
            'custom_cue' => 'Finish API documentation',
        ])
            ->assertCreated()
            ->assertJsonPath('data.context', 'focus')
            ->assertJsonPath('data.time_of_day', 'afternoon')
            ->assertJsonPath('data.custom_cue', 'Finish API documentation')
            ->assertJsonPath('data.is_custom', false)
            ->json('data');

        $secondGenerated = $this->postJson('/api/v1/motivation/dynamic-affirmations/generate', [
            'context' => 'focus',
        ])
            ->assertCreated()
            ->json('data');

        $this->assertNotSame($firstGenerated['text'], $secondGenerated['text']);

        $custom = $this->postJson('/api/v1/motivation/dynamic-affirmations', [
            'context' => 'calm',
            'text' => 'I take one steady breath before every meeting.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.is_custom', true)
            ->json('data');

        $this->getJson('/api/v1/motivation/dynamic-affirmations?context=calm')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.time_of_day', 'afternoon')
            ->assertJsonPath('data.0.id', $custom['id']);

        $this->patchJson("/api/v1/motivation/dynamic-affirmations/{$custom['id']}", [
            'is_favorite' => true,
            'text' => 'Updated calm affirmation.',
        ])
            ->assertOk()
            ->assertJsonPath('data.is_favorite', true)
            ->assertJsonPath('data.text', 'Updated calm affirmation.');

        $this->deleteJson("/api/v1/motivation/dynamic-affirmations/{$firstGenerated['id']}")
            ->assertNoContent();
    }

    public function test_a_user_receives_one_daily_quote_per_local_date_and_can_favorite_it(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 08:00:00', 'UTC'));

        $user = $this->onboardedUser(['timezone' => 'UTC']);
        Sanctum::actingAs($user);

        $quote = $this->getJson('/api/v1/motivation/quotes/today')
            ->assertOk()
            ->assertJsonPath('data.date', '2026-12-14')
            ->assertJsonPath('data.is_favorite', false)
            ->json('data');

        $this->getJson('/api/v1/motivation/quotes/today')
            ->assertOk()
            ->assertJsonPath('data.id', $quote['id']);

        $this->assertDatabaseCount('dp_daily_quotes', 1);

        $this->patchJson("/api/v1/motivation/quotes/{$quote['id']}", [
            'is_favorite' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.is_favorite', true);

        $this->getJson('/api/v1/motivation/quotes?favorites=1')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_motivation_records_are_isolated_per_user_and_forbidden_for_admins_and_guests(): void
    {
        $owner = $this->onboardedUser(['timezone' => 'UTC']);
        $other = $this->onboardedUser(['timezone' => 'UTC']);

        Sanctum::actingAs($owner);
        $affirmationId = $this->getJson('/api/v1/motivation/affirmations/today')->assertOk()->json('data.id');
        $dynamicId = $this->postJson('/api/v1/motivation/dynamic-affirmations/generate', ['context' => 'energy'])
            ->assertCreated()
            ->json('data.id');
        $quoteId = $this->getJson('/api/v1/motivation/quotes/today')->assertOk()->json('data.id');

        Sanctum::actingAs($other);
        $this->patchJson("/api/v1/motivation/affirmations/{$affirmationId}", ['is_favorite' => true])->assertForbidden();
        $this->patchJson("/api/v1/motivation/dynamic-affirmations/{$dynamicId}", ['is_favorite' => true])->assertForbidden();
        $this->deleteJson("/api/v1/motivation/dynamic-affirmations/{$dynamicId}")->assertForbidden();
        $this->patchJson("/api/v1/motivation/quotes/{$quoteId}", ['is_favorite' => true])->assertForbidden();

        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $this->getJson('/api/v1/motivation/affirmations/today')->assertForbidden();
        $this->postJson('/api/v1/motivation/dynamic-affirmations/generate', ['context' => 'focus'])->assertForbidden();
        $this->getJson('/api/v1/motivation/quotes/today')->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/motivation/affirmations/today')->assertUnauthorized();
        $this->getJson('/api/v1/motivation/dynamic-affirmations')->assertUnauthorized();
        $this->getJson('/api/v1/motivation/quotes/today')->assertUnauthorized();
    }

    public function test_motivation_endpoints_validate_inputs(): void
    {
        Sanctum::actingAs($this->onboardedUser(['timezone' => 'UTC']));

        $this->postJson('/api/v1/motivation/dynamic-affirmations/generate', [
            'context' => 'invalid-context',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['context']);

        $this->postJson('/api/v1/motivation/dynamic-affirmations', [
            'context' => 'focus',
            'text' => '',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['text']);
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
