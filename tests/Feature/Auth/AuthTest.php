<?php

use App\Models\User;

// ── Authentication Tests ───────────────────────────────────────────────────────

test('student can register with valid data', function () {
    $response = $this->postJson('/api/v1/auth/register', [
        'name'                  => 'Samuel Peniel',
        'email'                 => 'samuel@test.com',
        'password'              => 'Password@2026!',
        'password_confirmation' => 'Password@2026!',
        'education_system'      => 'Anglophone',
        'level'                 => 'GCE O Level',
        'school'                => 'GBHS Bamenda',
        'preferred_lang'        => 'en',
    ]);

    $response->assertStatus(201)
             ->assertJsonStructure(['message', 'data' => ['id', 'name', 'email', 'role']]);

    expect($response->json('data.role'))->toBe('student');
    $this->assertDatabaseHas('users', ['email' => 'samuel@test.com']);
});

test('registration validates education system and level combination', function () {
    $response = $this->postJson('/api/v1/auth/register', [
        'name'                  => 'Marie Dupont',
        'email'                 => 'marie@test.com',
        'password'              => 'Password@2026!',
        'password_confirmation' => 'Password@2026!',
        'education_system'      => 'Anglophone',
        'level'                 => 'BEPC',  // BEPC is Francophone — invalid for Anglophone
    ]);

    $response->assertStatus(422)
             ->assertJsonValidationErrors(['level']);
});

test('registration rejects duplicate email', function () {
    User::factory()->create(['email' => 'existing@test.com']);

    $response = $this->postJson('/api/v1/auth/register', [
        'name'                  => 'Another User',
        'email'                 => 'existing@test.com',
        'password'              => 'Password@2026!',
        'password_confirmation' => 'Password@2026!',
        'education_system'      => 'Anglophone',
        'level'                 => 'GCE O Level',
    ]);

    $response->assertStatus(422)
             ->assertJsonValidationErrors(['email']);
});

test('verified user can login', function () {
    $user = User::factory()->create([
        'password'          => bcrypt('Password@2026!'),
        'email_verified_at' => now(),
    ]);
    $user->assignRole('student');

    $response = $this->postJson('/api/v1/auth/login', [
        'email'    => $user->email,
        'password' => 'Password@2026!',
    ]);

    $response->assertOk()
             ->assertJsonStructure(['data' => ['token', 'token_type', 'user']]);

    expect($response->json('data.user.role'))->toBe('student');
});

test('unverified user can login without email verification', function () {
    $user = User::factory()->create([
        'password'          => bcrypt('Password@2026!'),
        'email_verified_at' => null,  // Not verified
    ]);
    $user->assignRole('student');

    $response = $this->postJson('/api/v1/auth/login', [
        'email'    => $user->email,
        'password' => 'Password@2026!',
    ]);

    $response->assertOk()
             ->assertJsonStructure(['data' => ['token', 'token_type', 'user']]);
});

test('suspended user cannot login', function () {
    $user = User::factory()->create([
        'password'          => bcrypt('Password@2026!'),
        'email_verified_at' => now(),
        'is_suspended'      => true,
    ]);
    $user->assignRole('student');

    $response = $this->postJson('/api/v1/auth/login', [
        'email'    => $user->email,
        'password' => 'Password@2026!',
    ]);

    $response->assertStatus(403)
             ->assertJson(['code' => 'account_suspended']);
});

test('wrong password returns validation error', function () {
    $user = User::factory()->create([
        'password'          => bcrypt('correct-password'),
        'email_verified_at' => now(),
    ]);

    $response = $this->postJson('/api/v1/auth/login', [
        'email'    => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertStatus(422);
});

test('authenticated user can logout', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole('student');
    $token = $user->createToken('test')->plainTextToken;

    $response = $this->withToken($token)->postJson('/api/v1/auth/logout');

    $response->assertOk()->assertJson(['message' => 'Logged out successfully.']);
    $this->assertDatabaseCount('personal_access_tokens', 0);
});

test('unauthenticated request to protected route returns 401', function () {
    $response = $this->getJson('/api/v1/user');
    $response->assertStatus(401);
});

// ── Role-Based Access Tests ────────────────────────────────────────────────────

test('student cannot access admin routes', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole('student');

    $response = $this->actingAs($user)->getJson('/api/v1/admin/users');
    $response->assertStatus(403);
});

test('academic admin cannot access super admin routes', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole('academic_admin');

    $response = $this->actingAs($user)->getJson('/api/v1/admin/users');
    $response->assertStatus(403);
});

test('super admin can access admin routes', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole('super_admin');

    $response = $this->actingAs($user)->getJson('/api/v1/admin/users');
    $response->assertOk();
});

test('authenticated user can get their own profile', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole('student');

    $response = $this->actingAs($user)->getJson('/api/v1/user');

    $response->assertOk()
             ->assertJsonStructure(['data' => ['id', 'name', 'email', 'role', 'level']]);
    expect($response->json('data.id'))->toBe($user->id);
});
