<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_create_list_update_complete_and_delete_priority_tasks(): void
    {
        $this->travelTo(Carbon::parse('2026-12-13 16:30:00', 'UTC'));

        $user = $this->onboardedUser(['timezone' => 'Asia/Manila']);
        Sanctum::actingAs($user);

        $low = $this->postJson('/api/v1/planner/tasks', [
            'title' => 'Water plants',
            'priority' => 'low',
        ])
            ->assertCreated()
            ->assertJsonPath('data.task_date', '2026-12-14')
            ->assertJsonPath('data.priority', 'low')
            ->assertJsonPath('data.deadline_status', 'none')
            ->json('data');

        $high = $this->postJson('/api/v1/planner/tasks', [
            'title' => 'Submit project proposal',
            'priority' => 'high',
            'due_at' => '2026-12-14 17:00:00',
        ])
            ->assertCreated()
            ->assertJsonPath('data.priority', 'high')
            ->assertJsonPath('data.deadline_status', 'due_today')
            ->json('data');

        $this->getJson('/api/v1/planner/tasks')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $high['id'])
            ->assertJsonPath('data.1.id', $low['id']);

        $this->patchJson("/api/v1/planner/tasks/{$high['id']}", [
            'completed' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.completed', true)
            ->assertJsonPath('data.deadline_status', 'completed');

        // Completed tasks move after incomplete tasks in the list.
        $this->getJson('/api/v1/planner/tasks')
            ->assertOk()
            ->assertJsonPath('data.0.id', $low['id'])
            ->assertJsonPath('data.1.id', $high['id']);

        $this->deleteJson("/api/v1/planner/tasks/{$low['id']}")
            ->assertNoContent();

        $this->assertDatabaseMissing('dp_tasks', ['id' => $low['id']]);
    }

    public function test_a_user_can_save_and_clear_task_notes(): void
    {
        $user = $this->onboardedUser(['timezone' => 'UTC']);
        Sanctum::actingAs($user);

        $taskId = $this->postJson('/api/v1/planner/tasks', [
            'title' => 'Prepare briefing',
        ])->assertCreated()->json('data.id');

        $this->putJson("/api/v1/planner/tasks/{$taskId}/notes", [
            'notes' => 'Include Q4 metrics and risk summary.',
        ])
            ->assertOk()
            ->assertJsonPath('data.notes', 'Include Q4 metrics and risk summary.');

        $this->putJson("/api/v1/planner/tasks/{$taskId}/notes", [
            'notes' => null,
        ])
            ->assertOk()
            ->assertJsonPath('data.notes', null);
    }

    public function test_deadlines_endpoint_returns_sorted_incomplete_deadlines_with_statuses(): void
    {
        $this->travelTo(Carbon::parse('2026-12-13 12:00:00', 'UTC'));

        $user = $this->onboardedUser(['timezone' => 'UTC']);
        Sanctum::actingAs($user);

        $overdue = $this->postJson('/api/v1/planner/tasks', [
            'title' => 'Overdue task',
            'priority' => 'high',
            'due_at' => '2026-12-13T10:00:00Z',
        ])->assertCreated()->json('data.id');

        $dueToday = $this->postJson('/api/v1/planner/tasks', [
            'title' => 'Due later today',
            'priority' => 'medium',
            'due_at' => '2026-12-13T18:00:00Z',
        ])->assertCreated()->json('data.id');

        $upcoming = $this->postJson('/api/v1/planner/tasks', [
            'title' => 'Next week task',
            'priority' => 'low',
            'due_at' => '2026-12-15T09:00:00Z',
        ])->assertCreated()->json('data.id');

        // Completed or no-due-date tasks should not appear in open deadlines.
        $completed = $this->postJson('/api/v1/planner/tasks', [
            'title' => 'Already done',
            'due_at' => '2026-12-13T11:00:00Z',
        ])->assertCreated()->json('data.id');
        $this->patchJson("/api/v1/planner/tasks/{$completed}", ['completed' => true])->assertOk();

        $this->postJson('/api/v1/planner/tasks', [
            'title' => 'No deadline',
        ])->assertCreated();

        $this->getJson('/api/v1/planner/deadlines')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id', $overdue)
            ->assertJsonPath('data.0.deadline_status', 'overdue')
            ->assertJsonPath('data.1.id', $dueToday)
            ->assertJsonPath('data.1.deadline_status', 'due_today')
            ->assertJsonPath('data.2.id', $upcoming)
            ->assertJsonPath('data.2.deadline_status', 'upcoming');
    }

    public function test_tasks_are_isolated_per_user_and_forbidden_for_admins_and_guests(): void
    {
        $owner = $this->onboardedUser(['timezone' => 'UTC']);
        $other = $this->onboardedUser(['timezone' => 'UTC']);

        Sanctum::actingAs($owner);
        $taskId = $this->postJson('/api/v1/planner/tasks', ['title' => 'Private task'])
            ->assertCreated()
            ->json('data.id');

        Sanctum::actingAs($other);
        $this->getJson('/api/v1/planner/tasks')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/planner/deadlines')->assertOk()->assertJsonCount(0, 'data');
        $this->patchJson("/api/v1/planner/tasks/{$taskId}", ['title' => 'Steal'])->assertForbidden();
        $this->putJson("/api/v1/planner/tasks/{$taskId}/notes", ['notes' => 'Steal'])->assertForbidden();
        $this->deleteJson("/api/v1/planner/tasks/{$taskId}")->assertForbidden();

        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $this->getJson('/api/v1/planner/tasks')->assertForbidden();
        $this->postJson('/api/v1/planner/tasks', ['title' => 'Admin task'])->assertForbidden();
        $this->getJson('/api/v1/planner/deadlines')->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/planner/tasks')->assertUnauthorized();
        $this->getJson('/api/v1/planner/deadlines')->assertUnauthorized();
    }

    public function test_task_endpoints_validate_inputs(): void
    {
        $user = $this->onboardedUser(['timezone' => 'UTC']);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/planner/tasks', [
            'title' => '',
            'priority' => 'urgent',
            'task_date' => 'not-a-date',
            'due_at' => 'not-a-datetime',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'priority', 'task_date', 'due_at']);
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
