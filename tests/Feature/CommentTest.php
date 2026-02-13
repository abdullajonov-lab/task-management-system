<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $manager;
    private User $user;
    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->manager = User::factory()->manager()->create();
        $this->user = User::factory()->user()->create();
        $this->task = Task::factory()->assigned($this->user)->create(['creator_id' => $this->manager->id]);
    }

    // ─── LIST COMMENTS ──────────────────────────────────────────

    public function test_admin_lists_comments(): void
    {
        TaskComment::factory()->count(3)->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->admin)->getJson("/api/tasks/{$this->task->id}/comments");

        $response->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_assigned_user_lists_comments(): void
    {
        TaskComment::factory()->count(2)->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)->getJson("/api/tasks/{$this->task->id}/comments");

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_unassigned_user_cannot_list_comments(): void
    {
        $otherUser = User::factory()->user()->create();
        $task = Task::factory()->create(['creator_id' => $this->manager->id]);

        $response = $this->actingAs($otherUser)->getJson("/api/tasks/{$task->id}/comments");

        $response->assertStatus(403);
    }

    public function test_comments_ordered_by_created_at(): void
    {
        TaskComment::factory()->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
            'content' => 'First',
            'created_at' => now()->subHour(),
        ]);
        TaskComment::factory()->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
            'content' => 'Second',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->getJson("/api/tasks/{$this->task->id}/comments");

        $response->assertOk();
        $data = $response->json('data');
        $this->assertEquals('First', $data[0]['content']);
        $this->assertEquals('Second', $data[1]['content']);
    }

    // ─── CREATE COMMENT ─────────────────────────────────────────

    public function test_admin_adds_comment(): void
    {
        $response = $this->actingAs($this->admin)->postJson("/api/tasks/{$this->task->id}/comments", [
            'content' => 'Admin comment',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.content', 'Admin comment');

        $this->assertDatabaseHas('task_comments', [
            'task_id' => $this->task->id,
            'user_id' => $this->admin->id,
            'content' => 'Admin comment',
        ]);
    }

    public function test_assigned_user_adds_comment(): void
    {
        $response = $this->actingAs($this->user)->postJson("/api/tasks/{$this->task->id}/comments", [
            'content' => 'User comment',
        ]);

        $response->assertStatus(201);
    }

    public function test_unassigned_user_cannot_add_comment(): void
    {
        $otherUser = User::factory()->user()->create();
        $task = Task::factory()->create(['creator_id' => $this->manager->id]);

        $response = $this->actingAs($otherUser)->postJson("/api/tasks/{$task->id}/comments", [
            'content' => 'Unauthorized comment',
        ]);

        $response->assertStatus(403);
    }

    public function test_comment_missing_content(): void
    {
        $response = $this->actingAs($this->admin)->postJson("/api/tasks/{$this->task->id}/comments", []);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_comment_too_long(): void
    {
        $response = $this->actingAs($this->admin)->postJson("/api/tasks/{$this->task->id}/comments", [
            'content' => str_repeat('x', 5001),
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_comment_returns_user_info(): void
    {
        $response = $this->actingAs($this->admin)->postJson("/api/tasks/{$this->task->id}/comments", [
            'content' => 'Test',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['data' => ['user' => ['id', 'username', 'avatar_initial']]]);
    }

    public function test_comment_on_nonexistent_task(): void
    {
        $response = $this->actingAs($this->admin)->postJson('/api/tasks/99999/comments', [
            'content' => 'Test',
        ]);

        $response->assertStatus(404);
    }

    public function test_comment_without_auth(): void
    {
        $response = $this->postJson("/api/tasks/{$this->task->id}/comments", [
            'content' => 'Test',
        ]);

        $response->assertStatus(401);
    }
}
