<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\WellBeing\Models\MoodEntry;
use App\Modules\WellBeing\Models\MoodReflection;
use App\Modules\WellBeing\Models\WellBeingCheckIn;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WellBeingTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_log_filter_update_and_manage_notes_on_mood_entries(): void
    {
        // 2026-12-13 16:30 UTC is 2026-12-14 00:30 in Asia/Manila.
        $this->travelTo(Carbon::parse('2026-12-13 16:30:00', 'UTC'));

        $user = $this->onboardedUser(['timezone' => 'Asia/Manila']);
        Sanctum::actingAs($user);

        $first = $this->postJson('/api/v1/well-being/mood-entries', [
            'mood' => 'great',
            'energy_level' => 5,
            'stress_level' => 1,
            'tags' => ['Sleep', 'Exercise', 'sleep'],
            'notes' => 'Rested and energized.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.entry_date', '2026-12-14')
            ->assertJsonPath('data.mood', 'great')
            ->assertJsonPath('data.mood_score', 5)
            ->assertJsonPath('data.tags', ['sleep', 'exercise'])
            ->json('data');

        $second = $this->postJson('/api/v1/well-being/mood-entries', [
            'mood' => 'low',
            'entry_date' => '2026-12-13',
            'energy_level' => 2,
            'stress_level' => 4,
        ])
            ->assertCreated()
            ->assertJsonPath('data.mood_score', 2)
            ->json('data');

        $this->getJson('/api/v1/well-being/mood-entries')
            ->assertOk()
            ->assertJsonPath('meta.count', 2)
            ->assertJsonPath('meta.average_score', 3.5)
            ->assertJsonPath('meta.latest_mood', 'great');

        // E02: Update and clear mood notes via dedicated notes endpoint.
        $this->patchJson("/api/v1/well-being/mood-entries/{$second['id']}/notes", [
            'notes' => 'Long afternoon meetings drained focus.',
        ])
            ->assertOk()
            ->assertJsonPath('data.notes', 'Long afternoon meetings drained focus.');

        $this->getJson('/api/v1/well-being/mood-entries?with_notes=1')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->patchJson("/api/v1/well-being/mood-entries/{$second['id']}/notes", [
            'notes' => '',
        ])
            ->assertOk()
            ->assertJsonPath('data.notes', null);

        $this->patchJson("/api/v1/well-being/mood-entries/{$first['id']}", [
            'mood' => 'good',
        ])
            ->assertOk()
            ->assertJsonPath('data.mood_score', 4);

        $this->deleteJson("/api/v1/well-being/mood-entries/{$second['id']}")
            ->assertNoContent();

        $this->assertDatabaseCount('dp_mood_entries', 1);
    }

    public function test_adaptive_mood_questions_adapt_to_latest_mood_and_time_of_day(): void
    {
        // 15:00 in Asia/Manila (07:00 UTC) -> afternoon.
        $this->travelTo(Carbon::parse('2026-12-14 07:00:00', 'UTC'));

        $user = $this->onboardedUser(['timezone' => 'Asia/Manila']);
        Sanctum::actingAs($user);

        // Log a stressed mood first so adaptive questions recommend 'stressed'.
        $this->postJson('/api/v1/well-being/mood-entries', [
            'mood' => 'stressed',
        ])->assertCreated();

        $this->getJson('/api/v1/well-being/adaptive-questions')
            ->assertOk()
            ->assertJsonPath('meta.time_of_day', 'afternoon')
            ->assertJsonPath('meta.recommended_mood', 'stressed');

        $firstPrompt = $this->postJson('/api/v1/well-being/adaptive-questions/prompt')
            ->assertCreated()
            ->assertJsonPath('data.mood', 'stressed')
            ->assertJsonPath('data.time_of_day', 'afternoon')
            ->assertJsonPath('data.answer', null)
            ->json('data');

        $secondPrompt = $this->postJson('/api/v1/well-being/adaptive-questions/prompt', [
            'mood' => 'stressed',
        ])
            ->assertCreated()
            ->json('data');

        $this->assertNotSame($firstPrompt['question'], $secondPrompt['question']);

        $this->patchJson("/api/v1/well-being/adaptive-questions/{$firstPrompt['id']}", [
            'answer' => 'Taking a short walk and deferring non-urgent emails.',
        ])
            ->assertOk()
            ->assertJsonPath('data.answer', 'Taking a short walk and deferring non-urgent emails.');

        $this->assertNotNull(MoodReflection::query()->findOrFail($firstPrompt['id'])->answered_at);

        $this->deleteJson("/api/v1/well-being/adaptive-questions/{$secondPrompt['id']}")
            ->assertNoContent();
    }

    public function test_a_user_can_schedule_complete_toggle_and_delete_wellbeing_check_ins(): void
    {
        // 2026-12-14 is a Monday in Asia/Manila.
        $this->travelTo(Carbon::parse('2026-12-14 04:00:00', 'UTC'));

        $user = $this->onboardedUser(['timezone' => 'Asia/Manila']);
        Sanctum::actingAs($user);

        $checkIn = $this->postJson('/api/v1/well-being/check-ins', [
            'title' => 'Midday grounding check-in',
            'check_in_time' => '13:00',
            'days_of_week' => ['fri', 'mon', 'mon'],
            'prompt_note' => 'Notice posture and breathing.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.days_of_week', ['mon', 'fri'])
            ->assertJsonPath('data.is_due_today', true)
            ->assertJsonPath('data.checked_in_today', false)
            ->json('data');

        $this->getJson('/api/v1/well-being/check-ins')
            ->assertOk()
            ->assertJsonPath('meta.today_weekday', 'mon')
            ->assertJsonCount(1, 'data');

        $this->patchJson("/api/v1/well-being/check-ins/{$checkIn['id']}", [
            'mark_completed' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.checked_in_today', true);

        $this->patchJson("/api/v1/well-being/check-ins/{$checkIn['id']}", [
            'enabled' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.enabled', false)
            ->assertJsonPath('data.is_due_today', false);

        $this->deleteJson("/api/v1/well-being/check-ins/{$checkIn['id']}")
            ->assertNoContent();

        $this->assertDatabaseCount('dp_wellbeing_check_ins', 0);
    }

    public function test_wellbeing_records_are_strictly_private_and_isolated_from_other_users_admins_and_guests(): void
    {
        $owner = $this->onboardedUser(['timezone' => 'UTC']);
        $other = $this->onboardedUser(['timezone' => 'UTC']);
        $admin = User::factory()->admin()->create();

        Sanctum::actingAs($owner);
        $entryId = $this->postJson('/api/v1/well-being/mood-entries', [
            'mood' => 'okay',
            'notes' => 'Private reflection.',
        ])->assertCreated()->json('data.id');

        $reflectionId = $this->postJson('/api/v1/well-being/adaptive-questions/prompt', [
            'mood' => 'okay',
        ])->assertCreated()->json('data.id');

        $checkInId = $this->postJson('/api/v1/well-being/check-ins', [
            'title' => 'Evening pause',
            'check_in_time' => '21:00',
        ])->assertCreated()->json('data.id');

        $entryModel = MoodEntry::query()->findOrFail($entryId);
        $reflectionModel = MoodReflection::query()->findOrFail($reflectionId);
        $checkInModel = WellBeingCheckIn::query()->findOrFail($checkInId);

        // Policy strictly denies admin read & write on private well-being models.
        $this->assertFalse(Gate::forUser($admin)->allows('viewAny', MoodEntry::class));
        $this->assertFalse(Gate::forUser($admin)->allows('view', $entryModel));
        $this->assertFalse(Gate::forUser($admin)->allows('update', $entryModel));
        $this->assertFalse(Gate::forUser($admin)->allows('viewAny', MoodReflection::class));
        $this->assertFalse(Gate::forUser($admin)->allows('view', $reflectionModel));
        $this->assertFalse(Gate::forUser($admin)->allows('viewAny', WellBeingCheckIn::class));
        $this->assertFalse(Gate::forUser($admin)->allows('view', $checkInModel));

        // Other user cannot list or mutate owner's records.
        Sanctum::actingAs($other);
        $this->getJson('/api/v1/well-being/mood-entries')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/well-being/adaptive-questions')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/well-being/check-ins')->assertOk()->assertJsonCount(0, 'data');

        $this->patchJson("/api/v1/well-being/mood-entries/{$entryId}", ['mood' => 'great'])->assertForbidden();
        $this->patchJson("/api/v1/well-being/mood-entries/{$entryId}/notes", ['notes' => 'x'])->assertForbidden();
        $this->deleteJson("/api/v1/well-being/mood-entries/{$entryId}")->assertForbidden();
        $this->patchJson("/api/v1/well-being/adaptive-questions/{$reflectionId}", ['answer' => 'x'])->assertForbidden();
        $this->deleteJson("/api/v1/well-being/adaptive-questions/{$reflectionId}")->assertForbidden();
        $this->patchJson("/api/v1/well-being/check-ins/{$checkInId}", ['enabled' => false])->assertForbidden();
        $this->deleteJson("/api/v1/well-being/check-ins/{$checkInId}")->assertForbidden();

        // Admin is forbidden from all well-being endpoints.
        Sanctum::actingAs($admin);
        $this->getJson('/api/v1/well-being/mood-entries')->assertForbidden();
        $this->postJson('/api/v1/well-being/mood-entries', ['mood' => 'good'])->assertForbidden();
        $this->getJson('/api/v1/well-being/adaptive-questions')->assertForbidden();
        $this->postJson('/api/v1/well-being/adaptive-questions/prompt')->assertForbidden();
        $this->getJson('/api/v1/well-being/check-ins')->assertForbidden();
        $this->postJson('/api/v1/well-being/check-ins', [
            'title' => 'Admin attempt',
            'check_in_time' => '09:00',
        ])->assertForbidden();

        // Guests are unauthorized.
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/well-being/mood-entries')->assertUnauthorized();
        $this->getJson('/api/v1/well-being/adaptive-questions')->assertUnauthorized();
        $this->getJson('/api/v1/well-being/check-ins')->assertUnauthorized();
    }

    public function test_wellbeing_endpoints_validate_inputs(): void
    {
        Sanctum::actingAs($this->onboardedUser(['timezone' => 'UTC']));

        $this->postJson('/api/v1/well-being/mood-entries', [
            'mood' => 'ecstatic',
            'energy_level' => 8,
            'stress_level' => 0,
            'entry_date' => '2026/12/14',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['mood', 'energy_level', 'stress_level', 'entry_date']);

        $this->postJson('/api/v1/well-being/adaptive-questions/prompt', [
            'mood' => 'unknown',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['mood']);

        $this->postJson('/api/v1/well-being/check-ins', [
            'title' => '',
            'check_in_time' => '25:99',
            'days_of_week' => ['funday'],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'check_in_time', 'days_of_week.0']);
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
