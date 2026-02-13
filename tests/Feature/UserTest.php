<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    // ─── LIST ───────────────────────────────────────────────────

    public function test_admin_lists_users(): void
    {
        User::factory()->count(3)->create();

        $response = $this->actingAs($this->admin)->getJson('/api/users');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(4, 'data') // 3 + admin
            ->assertJsonStructure(['meta' => ['total_users', 'active_users', 'pending_approval']]);
    }

    public function test_manager_cannot_list_users(): void
    {
        $manager = User::factory()->manager()->create();

        $response = $this->actingAs($manager)->getJson('/api/users');

        $response->assertStatus(403);
    }

    public function test_user_cannot_list_users(): void
    {
        $user = User::factory()->user()->create();

        $response = $this->actingAs($user)->getJson('/api/users');

        $response->assertStatus(403);
    }

    public function test_list_search_by_username(): void
    {
        User::factory()->create(['username' => 'john_doe']);
        User::factory()->create(['username' => 'jane_smith']);

        $response = $this->actingAs($this->admin)->getJson('/api/users?search=john');

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_list_search_by_email(): void
    {
        User::factory()->create(['email' => 'john@example.com']);
        User::factory()->create(['email' => 'jane@example.com']);

        $response = $this->actingAs($this->admin)->getJson('/api/users?search=john@');

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_list_filter_by_role(): void
    {
        User::factory()->manager()->count(2)->create();
        User::factory()->user()->count(3)->create();

        $response = $this->actingAs($this->admin)->getJson('/api/users?role=manager');

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_list_filter_by_status(): void
    {
        User::factory()->pending()->count(2)->create(['status' => 'pending']);

        $response = $this->actingAs($this->admin)->getJson('/api/users?status=pending');

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_list_meta_counts(): void
    {
        User::factory()->user()->count(2)->create();
        User::factory()->pending()->count(3)->create(['status' => 'pending']);

        $response = $this->actingAs($this->admin)->getJson('/api/users');

        $response->assertOk()
            ->assertJsonPath('meta.total_users', 6) // admin + 2 + 3
            ->assertJsonPath('meta.active_users', 3) // admin + 2
            ->assertJsonPath('meta.pending_approval', 3);
    }

    // ─── SHOW ───────────────────────────────────────────────────

    public function test_admin_shows_user(): void
    {
        $user = User::factory()->create(['username' => 'target']);

        $response = $this->actingAs($this->admin)->getJson("/api/users/{$user->id}");

        $response->assertOk()
            ->assertJsonPath('data.username', 'target');
    }

    public function test_show_nonexistent_user(): void
    {
        $response = $this->actingAs($this->admin)->getJson('/api/users/99999');

        $response->assertStatus(404);
    }

    // ─── UPDATE ROLE ────────────────────────────────────────────

    public function test_admin_updates_role(): void
    {
        $user = User::factory()->pending()->create(['status' => 'pending', 'role' => null]);

        $response = $this->actingAs($this->admin)->patchJson("/api/users/{$user->id}/role", [
            'role' => 'user',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.role', 'user');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => 'user']);
    }

    public function test_admin_removes_role(): void
    {
        $user = User::factory()->user()->create();

        $response = $this->actingAs($this->admin)->patchJson("/api/users/{$user->id}/role", [
            'role' => null,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.role', null);
    }

    public function test_cannot_change_own_role(): void
    {
        $response = $this->actingAs($this->admin)->patchJson("/api/users/{$this->admin->id}/role", [
            'role' => 'user',
        ]);

        $response->assertStatus(403)
            ->assertJsonPath('error.code', 'FORBIDDEN');
    }

    public function test_invalid_role_value(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($this->admin)->patchJson("/api/users/{$user->id}/role", [
            'role' => 'superadmin',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_manager_cannot_change_role(): void
    {
        $manager = User::factory()->manager()->create();
        $user = User::factory()->user()->create();

        $response = $this->actingAs($manager)->patchJson("/api/users/{$user->id}/role", [
            'role' => 'manager',
        ]);

        $response->assertStatus(403);
    }

    // ─── UPDATE STATUS ──────────────────────────────────────────

    public function test_admin_activates_user(): void
    {
        $user = User::factory()->create(['status' => 'pending', 'role' => 'user']);

        $response = $this->actingAs($this->admin)->patchJson("/api/users/{$user->id}/status", [
            'status' => 'active',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'active');
    }

    public function test_admin_deactivates_user(): void
    {
        $user = User::factory()->user()->create();

        $response = $this->actingAs($this->admin)->patchJson("/api/users/{$user->id}/status", [
            'status' => 'pending',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'pending');
    }

    public function test_cannot_activate_without_role(): void
    {
        $user = User::factory()->create(['status' => 'pending', 'role' => null]);

        $response = $this->actingAs($this->admin)->patchJson("/api/users/{$user->id}/status", [
            'status' => 'active',
        ]);

        $response->assertStatus(400)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_cannot_change_own_status(): void
    {
        $response = $this->actingAs($this->admin)->patchJson("/api/users/{$this->admin->id}/status", [
            'status' => 'pending',
        ]);

        $response->assertStatus(403);
    }

    public function test_invalid_status_value(): void
    {
        $user = User::factory()->user()->create();

        $response = $this->actingAs($this->admin)->patchJson("/api/users/{$user->id}/status", [
            'status' => 'banned',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_status_missing(): void
    {
        $user = User::factory()->user()->create();

        $response = $this->actingAs($this->admin)->patchJson("/api/users/{$user->id}/status", []);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    // ─── ASSIGNABLE ─────────────────────────────────────────────

    public function test_assignable_returns_active_users_with_role(): void
    {
        User::factory()->user()->count(2)->create();
        User::factory()->pending()->create(['status' => 'pending', 'role' => null]);

        $response = $this->actingAs($this->admin)->getJson('/api/users/assignable');

        $response->assertOk()
            ->assertJsonCount(3, 'data'); // admin + 2 users (not pending)
    }

    public function test_manager_can_access_assignable(): void
    {
        $manager = User::factory()->manager()->create();

        $response = $this->actingAs($manager)->getJson('/api/users/assignable');

        $response->assertOk();
    }

    public function test_user_cannot_access_assignable(): void
    {
        $user = User::factory()->user()->create();

        $response = $this->actingAs($user)->getJson('/api/users/assignable');

        $response->assertStatus(403);
    }

    public function test_assignable_search(): void
    {
        User::factory()->create(['username' => 'findme']);
        User::factory()->create(['username' => 'hidden']);

        $response = $this->actingAs($this->admin)->getJson('/api/users/assignable?search=findme');

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }
}
