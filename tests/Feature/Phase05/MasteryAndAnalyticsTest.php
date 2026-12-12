<?php

use App\Models\Topic;
use App\Models\User;
use Database\Seeders\SubjectSeeder;

test('student can load mastery map and update topic score', function () {
    $this->seed(SubjectSeeder::class);

    $student = User::factory()->create(['email_verified_at' => now()]);
    $student->assignRole('student');

    $topic = Topic::firstOrFail();

    $res = $this->actingAs($student)->postJson("/api/v1/mastery/{$topic->id}", [
        'score' => 35,
    ]);

    $res->assertOk()
        ->assertJsonPath('data.mastery_score', 35)
        ->assertJsonPath('data.ui_state', 'needs_work');

    $map = $this->actingAs($student)->getJson('/api/v1/mastery');
    $map->assertOk()
        ->assertJsonStructure(['data' => ['subjects', 'weak_topics']]);

    expect($map->json('data.weak_topics'))->toHaveCount(1);
});

test('submitting an exam session records history and updates subject mastery', function () {
    $this->seed(SubjectSeeder::class);

    $student = User::factory()->create(['email_verified_at' => now()]);
    $student->assignRole('student');

    $submit = $this->actingAs($student)->postJson('/api/v1/exams/submit', [
        'subject_name'       => 'Mathematics',
        'exam_system'        => 'GCE O Level',
        'total_questions'    => 10,
        'answered'           => 10,
        'correct'            => 8,
        'score_percent'      => 80,
        'time_taken_seconds' => 600,
    ]);

    $submit->assertStatus(201)
           ->assertJsonPath('data.score_percent', 80);

    $dash = $this->actingAs($student)->getJson('/api/v1/analytics/dashboard');
    $dash->assertOk()
         ->assertJsonPath('data.overall_score', 80)
         ->assertJsonPath('data.completed_exams_count', 1);
});

test('student can manage revision plan items', function () {
    $student = User::factory()->create(['email_verified_at' => now()]);
    $student->assignRole('student');

    $create = $this->actingAs($student)->postJson('/api/v1/revision-plan', [
        'title'   => 'Revise Quadratic Equations',
        'subject' => 'Mathematics',
    ]);
    $create->assertStatus(201);
    $id = $create->json('data.id');

    $this->actingAs($student)->patchJson("/api/v1/revision-plan/{$id}/toggle")
         ->assertOk()
         ->assertJsonPath('data.done', true);

    $this->actingAs($student)->getJson('/api/v1/revision-plan')
         ->assertOk()
         ->assertJsonCount(1, 'data');

    $this->actingAs($student)->deleteJson("/api/v1/revision-plan/{$id}")
         ->assertOk();
});

test('super admin can fetch live platform stats', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('super_admin');

    $res = $this->actingAs($admin)->getJson('/api/v1/admin/stats');
    $res->assertOk()
        ->assertJsonStructure(['data' => ['total_users', 'active_students', 'ai_requests', 'exams_completed', 'recent_users']]);
});
