<?php

use App\Models\User;
use App\Services\AI\AIProviderInterface;
use App\Services\AI\GeminiService;

// ── AI Tutor Tests ─────────────────────────────────────────────────────────────

beforeEach(function () {
    // Mock the AI provider — never call real Gemini API in tests
    $this->mockAI = $this->mock(AIProviderInterface::class);
});

test('student can send a chat message', function () {
    $this->mockAI->shouldReceive('chat')
        ->once()
        ->andReturn([
            'content'     => 'The quadratic formula is x = (-b ± √(b²-4ac)) / 2a.',
            'tokens_used' => 50,
            'model'       => 'gemini-3.8-flash',
        ]);

    $student = User::factory()->create(['email_verified_at' => now()]);
    $student->assignRole('student');

    $response = $this->actingAs($student)->postJson('/api/v1/ai/chat', [
        'message' => 'Explain the quadratic formula',
        'subject' => 'Mathematics',
        'language'=> 'en',
    ]);

    $response->assertOk()
             ->assertJsonStructure(['data' => ['conversation_id', 'message', 'tokens_used', 'model']]);
    expect($response->json('data.message'))->toContain('quadratic');
});

test('student can send message in French', function () {
    $this->mockAI->shouldReceive('chat')
        ->once()
        ->withArgs(fn ($msg, $hist, $ctx) => $ctx['language'] === 'fr')
        ->andReturn([
            'content'     => 'La formule quadratique est x = (-b ± √(b²-4ac)) / 2a.',
            'tokens_used' => 55,
            'model'       => 'gemini-3.8-flash',
        ]);

    $student = User::factory()->create(['email_verified_at' => now(), 'preferred_lang' => 'fr']);
    $student->assignRole('student');

    $response = $this->actingAs($student)->postJson('/api/v1/ai/chat', [
        'message'  => 'Explique la formule quadratique',
        'language' => 'fr',
    ]);

    $response->assertOk();
});

test('unauthenticated user cannot use AI tutor', function () {
    $response = $this->postJson('/api/v1/ai/chat', ['message' => 'Hello']);
    $response->assertStatus(401);
});

test('super admin role cannot use student AI tutor endpoint', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('super_admin');

    $response = $this->actingAs($admin)->postJson('/api/v1/ai/chat', [
        'message' => 'Hello',
    ]);
    $response->assertStatus(403);
});

test('chat message is too short returns validation error', function () {
    $student = User::factory()->create(['email_verified_at' => now()]);
    $student->assignRole('student');

    $response = $this->actingAs($student)->postJson('/api/v1/ai/chat', [
        'message' => 'H',  // Too short (min 2)
    ]);
    $response->assertStatus(422)->assertJsonValidationErrors(['message']);
});

test('GeminiService is configured with correct model from env', function () {
    config(['ai.gemini_model' => 'gemini-3.8-flash']);
    $service = new GeminiService();
    expect($service->getModel())->toBe('gemini-3.8-flash');
});

test('student can retrieve their conversation list', function () {
    $this->mockAI->shouldReceive('chat')->andReturn([
        'content' => 'Test reply', 'tokens_used' => 10, 'model' => 'gemini-3.8-flash'
    ]);

    $student = User::factory()->create(['email_verified_at' => now()]);
    $student->assignRole('student');

    // Create a conversation first
    $this->actingAs($student)->postJson('/api/v1/ai/chat', ['message' => 'Test question']);

    $response = $this->actingAs($student)->getJson('/api/v1/ai/conversations');
    $response->assertOk()->assertJsonStructure(['data']);
    expect(count($response->json('data')))->toBeGreaterThan(0);
});

test('GeminiService resolves dual tutoring modes from intent or explicit override', function () {
    $service = new GeminiService();

    expect($service->resolveTutorMode('Solve x^2 - 5x + 6 = 0 step by step'))->toBe('step_by_step')
        ->and($service->resolveTutorMode('Résoudre x^2 - 5x + 6 = 0 par factorisation'))->toBe('step_by_step')
        ->and($service->resolveTutorMode('Give me a hint to solve x^2 - 5x + 6 = 0'))->toBe('guided')
        ->and($service->resolveTutorMode('Donne-moi un indice sans la réponse'))->toBe('guided')
        ->and($service->resolveTutorMode('Explain photosynthesis'))->toBe('auto')
        ->and($service->resolveTutorMode('Explain photosynthesis', 'step_by_step'))->toBe('step_by_step')
        ->and($service->resolveTutorMode('Solve x^2 - 5x + 6 = 0', 'guided'))->toBe('guided');
});

test('chat endpoint forwards explicit tutoring mode to AI provider', function () {
    $this->mockAI->shouldReceive('chat')
        ->once()
        ->withArgs(fn ($msg, $hist, $ctx) => ($ctx['mode'] ?? null) === 'step_by_step')
        ->andReturn([
            'content'     => 'Step 1: Identify a=1, b=-5, c=6.',
            'tokens_used' => 45,
            'model'       => 'gemini-3.5-flash-lite',
        ]);

    $student = User::factory()->create(['email_verified_at' => now()]);
    $student->assignRole('student');

    $response = $this->actingAs($student)->postJson('/api/v1/ai/chat', [
        'message' => 'Solve x^2 - 5x + 6 = 0',
        'mode'    => 'step_by_step',
    ]);

    $response->assertOk();
});
