<?php

namespace Tests\Feature;

use App\Models\EmailCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    // ─── REGISTER ───────────────────────────────────────────────

    public function test_register_success(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'username' => 'testuser',
            'email' => 'test@mail.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.username', 'testuser')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.role', null);

        $this->assertDatabaseHas('users', [
            'username' => 'testuser',
            'email' => 'test@mail.com',
            'status' => 'pending',
        ]);
    }

    public function test_register_duplicate_username(): void
    {
        User::factory()->create(['username' => 'taken']);

        $response = $this->postJson('/api/auth/register', [
            'username' => 'taken',
            'email' => 'new@mail.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_register_duplicate_email(): void
    {
        User::factory()->create(['email' => 'taken@mail.com']);

        $response = $this->postJson('/api/auth/register', [
            'username' => 'newuser',
            'email' => 'taken@mail.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_register_password_too_short(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'username' => 'newuser',
            'email' => 'new@mail.com',
            'password' => '123',
            'password_confirmation' => '123',
        ]);

        $response->assertStatus(422);
    }

    public function test_register_password_mismatch(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'username' => 'newuser',
            'email' => 'new@mail.com',
            'password' => 'secret123',
            'password_confirmation' => 'different',
        ]);

        $response->assertStatus(422);
    }

    public function test_register_missing_fields(): void
    {
        $response = $this->postJson('/api/auth/register', []);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    // ─── LOGIN ──────────────────────────────────────────────────

    public function test_login_with_username(): void
    {
        User::factory()->admin()->create([
            'username' => 'admin',
            'password' => 'password',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'login' => 'admin',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['token', 'user']]);
    }

    public function test_login_with_email(): void
    {
        User::factory()->admin()->create([
            'email' => 'admin@test.com',
            'password' => 'password',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'login' => 'admin@test.com',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_login_wrong_password(): void
    {
        User::factory()->admin()->create([
            'username' => 'admin',
            'password' => 'password',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'login' => 'admin',
            'password' => 'wrongpass',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('error.code', 'INVALID_CREDENTIALS');
    }

    public function test_login_nonexistent_user(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'login' => 'nobody',
            'password' => 'password',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('error.code', 'INVALID_CREDENTIALS');
    }

    public function test_login_pending_account(): void
    {
        User::factory()->create([
            'username' => 'pending',
            'password' => 'password',
            'status' => 'pending',
            'role' => null,
        ]);

        $response = $this->postJson('/api/auth/login', [
            'login' => 'pending',
            'password' => 'password',
        ]);

        $response->assertStatus(403)
            ->assertJsonPath('error.code', 'ACCOUNT_PENDING');
    }

    public function test_login_active_but_no_role(): void
    {
        User::factory()->create([
            'username' => 'norole',
            'password' => 'password',
            'status' => 'active',
            'role' => null,
        ]);

        $response = $this->postJson('/api/auth/login', [
            'login' => 'norole',
            'password' => 'password',
        ]);

        $response->assertStatus(403)
            ->assertJsonPath('error.code', 'ACCOUNT_PENDING');
    }

    public function test_login_missing_fields(): void
    {
        $response = $this->postJson('/api/auth/login', []);

        $response->assertStatus(422);
    }

    // ─── EMAIL CODE ─────────────────────────────────────────────

    public function test_send_code_success(): void
    {
        User::factory()->admin()->create(['email' => 'user@test.com']);

        $response = $this->postJson('/api/auth/send-code', [
            'email' => 'user@test.com',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('email_codes', [
            'email' => 'user@test.com',
            'used' => false,
        ]);
    }

    public function test_send_code_nonexistent_email(): void
    {
        $response = $this->postJson('/api/auth/send-code', [
            'email' => 'nobody@test.com',
        ]);

        $response->assertStatus(422);
    }

    public function test_send_code_pending_account(): void
    {
        User::factory()->create([
            'email' => 'pending@test.com',
            'status' => 'pending',
            'role' => null,
        ]);

        $response = $this->postJson('/api/auth/send-code', [
            'email' => 'pending@test.com',
        ]);

        $response->assertStatus(403)
            ->assertJsonPath('error.code', 'ACCOUNT_PENDING');
    }

    public function test_verify_code_success(): void
    {
        User::factory()->admin()->create(['email' => 'user@test.com']);

        EmailCode::factory()->create([
            'email' => 'user@test.com',
            'code' => '654321',
            'expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->postJson('/api/auth/verify-code', [
            'email' => 'user@test.com',
            'code' => '654321',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['token', 'user']]);
    }

    public function test_verify_code_wrong_code(): void
    {
        User::factory()->admin()->create(['email' => 'user@test.com']);

        EmailCode::factory()->create([
            'email' => 'user@test.com',
            'code' => '654321',
        ]);

        $response = $this->postJson('/api/auth/verify-code', [
            'email' => 'user@test.com',
            'code' => '000000',
        ]);

        $response->assertStatus(400)
            ->assertJsonPath('error.code', 'CODE_INVALID');
    }

    public function test_verify_code_expired(): void
    {
        User::factory()->admin()->create(['email' => 'user@test.com']);

        EmailCode::factory()->expired()->create([
            'email' => 'user@test.com',
            'code' => '654321',
        ]);

        $response = $this->postJson('/api/auth/verify-code', [
            'email' => 'user@test.com',
            'code' => '654321',
        ]);

        $response->assertStatus(400)
            ->assertJsonPath('error.code', 'CODE_INVALID');
    }

    public function test_verify_code_already_used(): void
    {
        User::factory()->admin()->create(['email' => 'user@test.com']);

        EmailCode::factory()->used()->create([
            'email' => 'user@test.com',
            'code' => '654321',
        ]);

        $response = $this->postJson('/api/auth/verify-code', [
            'email' => 'user@test.com',
            'code' => '654321',
        ]);

        $response->assertStatus(400)
            ->assertJsonPath('error.code', 'CODE_INVALID');
    }

    public function test_verify_code_pending_account(): void
    {
        User::factory()->create([
            'email' => 'pending@test.com',
            'status' => 'pending',
            'role' => null,
        ]);

        EmailCode::factory()->create([
            'email' => 'pending@test.com',
            'code' => '654321',
        ]);

        $response = $this->postJson('/api/auth/verify-code', [
            'email' => 'pending@test.com',
            'code' => '654321',
        ]);

        $response->assertStatus(403)
            ->assertJsonPath('error.code', 'ACCOUNT_PENDING');
    }

    public function test_verify_code_invalidates_previous_codes(): void
    {
        User::factory()->admin()->create(['email' => 'user@test.com']);

        $this->postJson('/api/auth/send-code', ['email' => 'user@test.com']);
        $firstCode = EmailCode::where('email', 'user@test.com')->where('used', false)->first()->code;

        $this->postJson('/api/auth/send-code', ['email' => 'user@test.com']);

        $response = $this->postJson('/api/auth/verify-code', [
            'email' => 'user@test.com',
            'code' => $firstCode,
        ]);

        $response->assertStatus(400);
    }

    // ─── LOGOUT ─────────────────────────────────────────────────

    public function test_logout_success(): void
    {
        $user = User::factory()->admin()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/auth/logout');

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_logout_without_auth(): void
    {
        $response = $this->postJson('/api/auth/logout');

        $response->assertStatus(401);
    }

    // ─── ME ─────────────────────────────────────────────────────

    public function test_me_returns_current_user(): void
    {
        $user = User::factory()->admin()->create(['username' => 'myadmin']);

        $response = $this->actingAs($user)->getJson('/api/auth/me');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.username', 'myadmin')
            ->assertJsonPath('data.role', 'admin');
    }

    public function test_me_without_auth(): void
    {
        $response = $this->getJson('/api/auth/me');

        $response->assertStatus(401);
    }

    public function test_me_returns_avatar_initial(): void
    {
        $user = User::factory()->admin()->create(['username' => 'ZenUser']);

        $response = $this->actingAs($user)->getJson('/api/auth/me');

        $response->assertOk()
            ->assertJsonPath('data.avatar_initial', 'Z');
    }
}
