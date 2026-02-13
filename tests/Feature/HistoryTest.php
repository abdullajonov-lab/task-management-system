<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\TaskHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $manager;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->manager = User::factory()->manager()->create();
        $this->user = User::factory()->user()->create();
    }

    // ─── TASK HISTORY ───────────────────────────────────────────

    public function test_admin_views_task_history(): void
    {
        $task = Task::factory()->create(['creator_id' => $this->admin->id]);
        TaskHistory::create([
            'task_id' => $task->id,
            'user_id' => $this->admin->id,
            'action' => 'created',
        ]);

        $response = $this->actingAs($this->admin)->getJson("/api/tasks/{$task->id}/history");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure(['meta' => ['total_events', 'participants', 'status_changes']]);
    }

    public function test_assigned_user_views_task_history(): void
    {
        $task = Task::factory()->assigned($this->user)->create(['creator_id' => $this->manager->id]);
        TaskHistory::create([
            'task_id' => $task->id,
            'user_id' => $this->manager->id,
            'action' => 'created',
        ]);

        $response = $this->actingAs($this->user)->getJson("/api/tasks/{$task->id}/history");

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_unassigned_user_cannot_view_task_history(): void
    {
        $task = Task::factory()->create(['creator_id' => $this->manager->id]);

        $response = $this->actingAs($this->user)->getJson("/api/tasks/{$task->id}/history");

        $response->assertStatus(403);
    }

    public function test_task_history_meta_counts(): void
    {
        $task = Task::factory()->create(['creator_id' => $this->admin->id]);

        TaskHistory::create(['task_id' => $task->id, 'user_id' => $this->admin->id, 'action' => 'created']);
        TaskHistory::create(['task_id' => $task->id, 'user_id' => $this->admin->id, 'action' => 'status_changed', 'field' => 'status', 'old_value' => 'pending', 'new_value' => 'in_progress']);
        TaskHistory::create(['task_id' => $task->id, 'user_id' => $this->user->id, 'action' => 'status_changed', 'field' => 'status', 'old_value' => 'in_progress', 'new_value' => 'done']);

        $response = $this->actingAs($this->admin)->getJson("/api/tasks/{$task->id}/history");

        $response->assertOk()
            ->assertJsonPath('meta.total_events', 3)
            ->assertJsonPath('meta.participants', 2)
            ->assertJsonPath('meta.status_changes', 2);
    }

    public function test_history_records_old_and_new_values(): void
    {
        $task = Task::factory()->create([
            'creator_id' => $this->admin->id,
            'status' => 'pending',
        ]);

        // Update via API
        $this->actingAs($this->admin)->putJson("/api/tasks/{$task->id}", [
            'status' => 'in_progress',
        ]);

        $history = TaskHistory::where('task_id', $task->id)
            ->where('action', 'status_changed')
            ->first();

        $this->assertNotNull($history);
        $this->assertEquals('status', $history->field);
        $this->assertEquals('pending', $history->old_value);
        $this->assertEquals('in_progress', $history->new_value);
    }

    public function test_history_records_title_change(): void
    {
        $task = Task::factory()->create([
            'creator_id' => $this->admin->id,
            'title' => 'Old Title',
        ]);

        $this->actingAs($this->admin)->putJson("/api/tasks/{$task->id}", [
            'title' => 'New Title',
        ]);

        $this->assertDatabaseHas('task_histories', [
            'task_id' => $task->id,
            'action' => 'updated',
            'field' => 'title',
            'old_value' => 'Old Title',
            'new_value' => 'New Title',
        ]);
    }

    public function test_assign_creates_history_with_names(): void
    {
        $task = Task::factory()->create(['creator_id' => $this->admin->id]);

        $this->actingAs($this->admin)->patchJson("/api/tasks/{$task->id}/assign", [
            'assignee_id' => $this->user->id,
        ]);

        $history = TaskHistory::where('task_id', $task->id)
            ->where('action', 'assigned')
            ->first();

        $this->assertNotNull($history);
        $this->assertEquals('assignee_id', $history->field);
        $this->assertNull($history->old_value);
        $this->assertStringContainsString($this->user->username, $history->new_value);
    }

    public function test_unassign_creates_history(): void
    {
        $task = Task::factory()->assigned($this->user)->create(['creator_id' => $this->admin->id]);

        $this->actingAs($this->admin)->patchJson("/api/tasks/{$task->id}/unassign");

        $history = TaskHistory::where('task_id', $task->id)
            ->where('action', 'unassigned')
            ->first();

        $this->assertNotNull($history);
        $this->assertStringContainsString($this->user->username, $history->old_value);
        $this->assertNull($history->new_value);
    }

    public function test_create_task_logs_created_history(): void
    {
        $this->actingAs($this->admin)->postJson('/api/tasks', [
            'title' => 'New task',
            'description' => 'Description',
        ]);

        $task = Task::where('title', 'New task')->first();

        $this->assertDatabaseHas('task_histories', [
            'task_id' => $task->id,
            'action' => 'created',
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_delete_task_logs_deleted_history(): void
    {
        $task = Task::factory()->create(['creator_id' => $this->admin->id]);

        $this->actingAs($this->admin)->deleteJson("/api/tasks/{$task->id}");

        $this->assertDatabaseHas('task_histories', [
            'task_id' => null,
            'action' => 'deleted',
        ]);
    }

    // ─── GLOBAL HISTORY (ADMIN) ─────────────────────────────────

    public function test_admin_views_global_history(): void
    {
        $task = Task::factory()->create(['creator_id' => $this->admin->id]);
        TaskHistory::create(['task_id' => $task->id, 'user_id' => $this->admin->id, 'action' => 'created']);
        TaskHistory::create(['task_id' => $task->id, 'user_id' => $this->admin->id, 'action' => 'assigned', 'field' => 'assignee_id']);

        $response = $this->actingAs($this->admin)->getJson('/api/tasks-history');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['meta' => ['total_events', 'tasks_created', 'status_changes', 'assignments']]);
    }

    public function test_manager_cannot_view_global_history(): void
    {
        $response = $this->actingAs($this->manager)->getJson('/api/tasks-history');

        $response->assertStatus(403);
    }

    public function test_user_cannot_view_global_history(): void
    {
        $response = $this->actingAs($this->user)->getJson('/api/tasks-history');

        $response->assertStatus(403);
    }

    public function test_global_history_filter_by_action(): void
    {
        $task = Task::factory()->create(['creator_id' => $this->admin->id]);
        TaskHistory::create(['task_id' => $task->id, 'user_id' => $this->admin->id, 'action' => 'created']);
        TaskHistory::create(['task_id' => $task->id, 'user_id' => $this->admin->id, 'action' => 'assigned', 'field' => 'assignee_id']);
        TaskHistory::create(['task_id' => $task->id, 'user_id' => $this->admin->id, 'action' => 'status_changed', 'field' => 'status']);

        $response = $this->actingAs($this->admin)->getJson('/api/tasks-history?action=assigned');

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_global_history_search(): void
    {
        $task = Task::factory()->create(['creator_id' => $this->admin->id, 'title' => 'Unique Task Name']);
        TaskHistory::create(['task_id' => $task->id, 'user_id' => $this->admin->id, 'action' => 'created']);

        $otherTask = Task::factory()->create(['creator_id' => $this->admin->id, 'title' => 'Other Task']);
        TaskHistory::create(['task_id' => $otherTask->id, 'user_id' => $this->admin->id, 'action' => 'created']);

        $response = $this->actingAs($this->admin)->getJson('/api/tasks-history?search=Unique');

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_global_history_includes_task_info(): void
    {
        $task = Task::factory()->create(['creator_id' => $this->admin->id, 'title' => 'My Task']);
        TaskHistory::create(['task_id' => $task->id, 'user_id' => $this->admin->id, 'action' => 'created']);

        $response = $this->actingAs($this->admin)->getJson('/api/tasks-history');

        $response->assertOk();
        $data = $response->json('data.0');
        $this->assertEquals('My Task', $data['task']['title']);
    }

    public function test_global_history_meta_stats(): void
    {
        $task = Task::factory()->create(['creator_id' => $this->admin->id]);
        TaskHistory::create(['task_id' => $task->id, 'user_id' => $this->admin->id, 'action' => 'created']);
        TaskHistory::create(['task_id' => $task->id, 'user_id' => $this->admin->id, 'action' => 'assigned', 'field' => 'assignee_id']);
        TaskHistory::create(['task_id' => $task->id, 'user_id' => $this->admin->id, 'action' => 'status_changed', 'field' => 'status']);
        TaskHistory::create(['task_id' => $task->id, 'user_id' => $this->admin->id, 'action' => 'status_changed', 'field' => 'status']);

        $response = $this->actingAs($this->admin)->getJson('/api/tasks-history');

        $response->assertOk()
            ->assertJsonPath('meta.total_events', 4)
            ->assertJsonPath('meta.tasks_created', 1)
            ->assertJsonPath('meta.status_changes', 2)
            ->assertJsonPath('meta.assignments', 1);
    }

    public function test_global_history_without_auth(): void
    {
        $this->getJson('/api/tasks-history')->assertStatus(401);
    }
}
