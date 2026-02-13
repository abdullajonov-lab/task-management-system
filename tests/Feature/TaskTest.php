<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskTest extends TestCase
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

    // ─── LIST ───────────────────────────────────────────────────

    public function test_admin_sees_all_tasks(): void
    {
        Task::factory()->count(3)->create(['creator_id' => $this->manager->id]);
        Task::factory()->assigned($this->user)->create(['creator_id' => $this->manager->id]);

        $response = $this->actingAs($this->admin)->getJson('/api/tasks');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('meta.total', 4);
    }

    public function test_manager_sees_all_tasks(): void
    {
        Task::factory()->count(3)->create(['creator_id' => $this->admin->id]);

        $response = $this->actingAs($this->manager)->getJson('/api/tasks');

        $response->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_user_sees_only_assigned_tasks(): void
    {
        Task::factory()->assigned($this->user)->count(2)->create(['creator_id' => $this->manager->id]);
        Task::factory()->count(3)->create(['creator_id' => $this->manager->id]);

        $response = $this->actingAs($this->user)->getJson('/api/tasks');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2);
    }

    public function test_list_filter_by_status(): void
    {
        Task::factory()->create(['creator_id' => $this->admin->id, 'status' => 'pending']);
        Task::factory()->inProgress()->create(['creator_id' => $this->admin->id]);
        Task::factory()->done()->create(['creator_id' => $this->admin->id]);

        $response = $this->actingAs($this->admin)->getJson('/api/tasks?status=pending');

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_list_filter_by_assignee(): void
    {
        Task::factory()->assigned($this->user)->count(2)->create(['creator_id' => $this->manager->id]);
        Task::factory()->create(['creator_id' => $this->manager->id]);

        $response = $this->actingAs($this->admin)->getJson("/api/tasks?assignee_id={$this->user->id}");

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_list_search(): void
    {
        Task::factory()->create(['title' => 'Fix authentication bug', 'creator_id' => $this->admin->id]);
        Task::factory()->create(['title' => 'Update readme', 'creator_id' => $this->admin->id]);

        $response = $this->actingAs($this->admin)->getJson('/api/tasks?search=authentication');

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_list_meta_stats(): void
    {
        Task::factory()->create(['status' => 'pending', 'creator_id' => $this->admin->id]);
        Task::factory()->inProgress()->create(['creator_id' => $this->admin->id]);
        Task::factory()->done()->count(2)->create(['creator_id' => $this->admin->id]);

        $response = $this->actingAs($this->admin)->getJson('/api/tasks');

        $response->assertOk()
            ->assertJsonPath('meta.total', 4)
            ->assertJsonPath('meta.pending', 1)
            ->assertJsonPath('meta.in_progress', 1)
            ->assertJsonPath('meta.done', 2);
    }

    public function test_list_without_auth(): void
    {
        $this->getJson('/api/tasks')->assertStatus(401);
    }

    // ─── CREATE ─────────────────────────────────────────────────

    public function test_admin_creates_task(): void
    {
        $response = $this->actingAs($this->admin)->postJson('/api/tasks', [
            'title' => 'New task',
            'description' => 'Task description',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.title', 'New task')
            ->assertJsonPath('data.status', 'pending');

        $this->assertDatabaseHas('tasks', ['title' => 'New task', 'creator_id' => $this->admin->id]);
    }

    public function test_manager_creates_task(): void
    {
        $response = $this->actingAs($this->manager)->postJson('/api/tasks', [
            'title' => 'Manager task',
            'description' => 'Description',
        ]);

        $response->assertStatus(201);
    }

    public function test_user_cannot_create_task(): void
    {
        $response = $this->actingAs($this->user)->postJson('/api/tasks', [
            'title' => 'User task',
            'description' => 'Description',
        ]);

        $response->assertStatus(403);
    }

    public function test_create_task_with_assignee(): void
    {
        $response = $this->actingAs($this->admin)->postJson('/api/tasks', [
            'title' => 'Assigned task',
            'description' => 'Description',
            'assignee_id' => $this->user->id,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.assignee.id', $this->user->id);

        // Should create history entries: created + assigned
        $this->assertDatabaseHas('task_histories', ['action' => 'created']);
        $this->assertDatabaseHas('task_histories', ['action' => 'assigned']);
    }

    public function test_create_task_with_inactive_assignee(): void
    {
        $pending = User::factory()->pending()->create(['status' => 'pending']);

        $response = $this->actingAs($this->admin)->postJson('/api/tasks', [
            'title' => 'Task',
            'description' => 'Description',
            'assignee_id' => $pending->id,
        ]);

        $response->assertStatus(400)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_create_task_with_due_date(): void
    {
        $response = $this->actingAs($this->admin)->postJson('/api/tasks', [
            'title' => 'Deadline task',
            'description' => 'Description',
            'due_date' => '2025-06-15',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.due_date', '2025-06-15');
    }

    public function test_create_task_missing_title(): void
    {
        $response = $this->actingAs($this->admin)->postJson('/api/tasks', [
            'description' => 'Description',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_create_task_missing_description(): void
    {
        $response = $this->actingAs($this->admin)->postJson('/api/tasks', [
            'title' => 'Title',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_create_task_invalid_status(): void
    {
        $response = $this->actingAs($this->admin)->postJson('/api/tasks', [
            'title' => 'Title',
            'description' => 'Desc',
            'status' => 'invalid_status',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_create_task_invalid_due_date_format(): void
    {
        $response = $this->actingAs($this->admin)->postJson('/api/tasks', [
            'title' => 'Title',
            'description' => 'Desc',
            'due_date' => '15/06/2025',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    // ─── SHOW ───────────────────────────────────────────────────

    public function test_admin_views_any_task(): void
    {
        $task = Task::factory()->create(['creator_id' => $this->manager->id]);

        $response = $this->actingAs($this->admin)->getJson("/api/tasks/{$task->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $task->id);
    }

    public function test_user_views_assigned_task(): void
    {
        $task = Task::factory()->assigned($this->user)->create(['creator_id' => $this->manager->id]);

        $response = $this->actingAs($this->user)->getJson("/api/tasks/{$task->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $task->id);
    }

    public function test_user_cannot_view_unassigned_task(): void
    {
        $task = Task::factory()->create(['creator_id' => $this->manager->id]);

        $response = $this->actingAs($this->user)->getJson("/api/tasks/{$task->id}");

        $response->assertStatus(403)
            ->assertJsonPath('error.code', 'FORBIDDEN');
    }

    public function test_show_includes_comments_and_history(): void
    {
        $task = Task::factory()->create(['creator_id' => $this->admin->id]);

        $response = $this->actingAs($this->admin)->getJson("/api/tasks/{$task->id}");

        $response->assertOk()
            ->assertJsonStructure(['data' => ['comments', 'history']]);
    }

    public function test_show_nonexistent_task(): void
    {
        $response = $this->actingAs($this->admin)->getJson('/api/tasks/99999');

        $response->assertStatus(404);
    }

    // ─── UPDATE ─────────────────────────────────────────────────

    public function test_admin_updates_all_fields(): void
    {
        $task = Task::factory()->create(['creator_id' => $this->admin->id, 'title' => 'Old title']);

        $response = $this->actingAs($this->admin)->putJson("/api/tasks/{$task->id}", [
            'title' => 'New title',
            'description' => 'New desc',
            'status' => 'in_progress',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.title', 'New title')
            ->assertJsonPath('data.status', 'in_progress');
    }

    public function test_user_updates_only_status(): void
    {
        $task = Task::factory()->assigned($this->user)->create([
            'creator_id' => $this->manager->id,
            'title' => 'Original',
        ]);

        $response = $this->actingAs($this->user)->putJson("/api/tasks/{$task->id}", [
            'status' => 'in_progress',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'in_progress')
            ->assertJsonPath('data.title', 'Original'); // title unchanged
    }

    public function test_user_cannot_update_unassigned_task(): void
    {
        $task = Task::factory()->create(['creator_id' => $this->manager->id]);

        $response = $this->actingAs($this->user)->putJson("/api/tasks/{$task->id}", [
            'status' => 'in_progress',
        ]);

        $response->assertStatus(403);
    }

    public function test_update_tracks_history_with_old_new_values(): void
    {
        $task = Task::factory()->create([
            'creator_id' => $this->admin->id,
            'status' => 'pending',
            'title' => 'Original Title',
        ]);

        $this->actingAs($this->admin)->putJson("/api/tasks/{$task->id}", [
            'status' => 'in_progress',
            'title' => 'Updated Title',
        ]);

        $this->assertDatabaseHas('task_histories', [
            'task_id' => $task->id,
            'action' => 'status_changed',
            'field' => 'status',
            'old_value' => 'pending',
            'new_value' => 'in_progress',
        ]);

        $this->assertDatabaseHas('task_histories', [
            'task_id' => $task->id,
            'action' => 'updated',
            'field' => 'title',
            'old_value' => 'Original Title',
            'new_value' => 'Updated Title',
        ]);
    }

    public function test_update_same_value_no_history(): void
    {
        $task = Task::factory()->create([
            'creator_id' => $this->admin->id,
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin)->putJson("/api/tasks/{$task->id}", [
            'status' => 'pending',
        ]);

        $this->assertDatabaseMissing('task_histories', [
            'task_id' => $task->id,
            'action' => 'status_changed',
        ]);
    }

    public function test_update_invalid_status(): void
    {
        $task = Task::factory()->create(['creator_id' => $this->admin->id]);

        $response = $this->actingAs($this->admin)->putJson("/api/tasks/{$task->id}", [
            'status' => 'invalid',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    // ─── DELETE ──────────────────────────────────────────────────

    public function test_admin_deletes_task(): void
    {
        $task = Task::factory()->create(['creator_id' => $this->admin->id]);

        $response = $this->actingAs($this->admin)->deleteJson("/api/tasks/{$task->id}");

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_manager_deletes_task(): void
    {
        $task = Task::factory()->create(['creator_id' => $this->manager->id]);

        $response = $this->actingAs($this->manager)->deleteJson("/api/tasks/{$task->id}");

        $response->assertOk();
    }

    public function test_user_cannot_delete_task(): void
    {
        $task = Task::factory()->assigned($this->user)->create(['creator_id' => $this->manager->id]);

        $response = $this->actingAs($this->user)->deleteJson("/api/tasks/{$task->id}");

        $response->assertStatus(403);
    }

    public function test_delete_logs_history(): void
    {
        $task = Task::factory()->create(['creator_id' => $this->admin->id]);

        $this->actingAs($this->admin)->deleteJson("/api/tasks/{$task->id}");

        $this->assertDatabaseHas('task_histories', [
            'task_id' => null,
            'action' => 'deleted',
        ]);
    }

    // ─── ASSIGN ─────────────────────────────────────────────────

    public function test_admin_assigns_user(): void
    {
        $task = Task::factory()->create(['creator_id' => $this->admin->id]);

        $response = $this->actingAs($this->admin)->patchJson("/api/tasks/{$task->id}/assign", [
            'assignee_id' => $this->user->id,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.assignee.id', $this->user->id);

        $this->assertDatabaseHas('task_histories', [
            'task_id' => $task->id,
            'action' => 'assigned',
            'field' => 'assignee_id',
        ]);
    }

    public function test_assign_inactive_user(): void
    {
        $pending = User::factory()->create(['status' => 'pending', 'role' => null]);
        $task = Task::factory()->create(['creator_id' => $this->admin->id]);

        $response = $this->actingAs($this->admin)->patchJson("/api/tasks/{$task->id}/assign", [
            'assignee_id' => $pending->id,
        ]);

        $response->assertStatus(400);
    }

    public function test_user_cannot_assign(): void
    {
        $task = Task::factory()->assigned($this->user)->create(['creator_id' => $this->manager->id]);

        $response = $this->actingAs($this->user)->patchJson("/api/tasks/{$task->id}/assign", [
            'assignee_id' => $this->user->id,
        ]);

        $response->assertStatus(403);
    }

    public function test_reassign_tracks_old_assignee(): void
    {
        $otherUser = User::factory()->user()->create();
        $task = Task::factory()->assigned($this->user)->create(['creator_id' => $this->admin->id]);

        $this->actingAs($this->admin)->patchJson("/api/tasks/{$task->id}/assign", [
            'assignee_id' => $otherUser->id,
        ]);

        $history = \App\Models\TaskHistory::where('task_id', $task->id)
            ->where('action', 'assigned')
            ->latest('id')
            ->first();

        $this->assertNotNull($history);
        $this->assertStringContains($this->user->username, $history->old_value);
        $this->assertStringContains($otherUser->username, $history->new_value);
    }

    // ─── UNASSIGN ───────────────────────────────────────────────

    public function test_unassign_success(): void
    {
        $task = Task::factory()->assigned($this->user)->create(['creator_id' => $this->admin->id]);

        $response = $this->actingAs($this->admin)->patchJson("/api/tasks/{$task->id}/unassign");

        $response->assertOk()
            ->assertJsonPath('data.assignee', null);

        $this->assertDatabaseHas('task_histories', [
            'task_id' => $task->id,
            'action' => 'unassigned',
        ]);
    }

    public function test_unassign_no_assignee(): void
    {
        $task = Task::factory()->create(['creator_id' => $this->admin->id, 'assignee_id' => null]);

        $response = $this->actingAs($this->admin)->patchJson("/api/tasks/{$task->id}/unassign");

        $response->assertStatus(400)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_user_cannot_unassign(): void
    {
        $task = Task::factory()->assigned($this->user)->create(['creator_id' => $this->manager->id]);

        $response = $this->actingAs($this->user)->patchJson("/api/tasks/{$task->id}/unassign");

        $response->assertStatus(403);
    }

    // ─── HELPERS ────────────────────────────────────────────────

    private function assertStringContains(string $needle, ?string $haystack): void
    {
        $this->assertNotNull($haystack);
        $this->assertStringContainsString($needle, $haystack);
    }
}
