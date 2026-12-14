<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AlarmClockTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_create_list_toggle_update_and_delete_alarms(): void
    {
        $user = $this->onboardedUser();
        Sanctum::actingAs($user);

        $later = $this->postJson('/api/v1/time-tools/alarms', [
            'label' => 'Evening wrap-up',
            'alarm_time' => '18:30',
            'days_of_week' => ['fri', 'mon', 'mon'],
        ])
            ->assertCreated()
            ->assertJsonPath('data.alarm_time', '18:30')
            ->assertJsonPath('data.days_of_week', ['mon', 'fri'])
            ->assertJsonPath('data.enabled', true)
            ->json('data');

        $earlier = $this->postJson('/api/v1/time-tools/alarms', [
            'label' => 'Morning standup',
            'alarm_time' => '07:45',
        ])
            ->assertCreated()
            ->assertJsonPath('data.days_of_week', [])
            ->json('data');

        // Ordered by alarm_time ascending.
        $this->getJson('/api/v1/time-tools/alarms')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $earlier['id'])
            ->assertJsonPath('data.1.id', $later['id']);

        $this->patchJson("/api/v1/time-tools/alarms/{$later['id']}", [
            'enabled' => false,
            'alarm_time' => '19:00',
        ])
            ->assertOk()
            ->assertJsonPath('data.enabled', false)
            ->assertJsonPath('data.alarm_time', '19:00');

        $this->deleteJson("/api/v1/time-tools/alarms/{$earlier['id']}")
            ->assertNoContent();

        $this->assertDatabaseMissing('dp_alarms', ['id' => $earlier['id']]);
    }

    public function test_alarms_are_isolated_per_user_and_forbidden_for_admins_and_guests(): void
    {
        $owner = $this->onboardedUser();
        $other = $this->onboardedUser();

        Sanctum::actingAs($owner);
        $alarmId = $this->postJson('/api/v1/time-tools/alarms', [
            'label' => 'Owner alarm',
            'alarm_time' => '08:00',
        ])->assertCreated()->json('data.id');

        Sanctum::actingAs($other);
        $this->getJson('/api/v1/time-tools/alarms')->assertOk()->assertJsonCount(0, 'data');
        $this->patchJson("/api/v1/time-tools/alarms/{$alarmId}", ['enabled' => false])->assertForbidden();
        $this->deleteJson("/api/v1/time-tools/alarms/{$alarmId}")->assertForbidden();

        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $this->getJson('/api/v1/time-tools/alarms')->assertForbidden();
        $this->postJson('/api/v1/time-tools/alarms', ['label' => 'Admin', 'alarm_time' => '08:00'])->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/time-tools/alarms')->assertUnauthorized();
    }

    public function test_alarms_validate_time_format_and_weekdays(): void
    {
        Sanctum::actingAs($this->onboardedUser());

        $this->postJson('/api/v1/time-tools/alarms', [
            'label' => '',
            'alarm_time' => '25:99',
            'days_of_week' => ['funday'],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['label', 'alarm_time', 'days_of_week.0']);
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
