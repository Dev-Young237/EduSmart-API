<?php
// Migration: 2026_01_01_000006_create_student_progress_tables.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Knowledge Mastery Map — per-topic mastery per student
        Schema::create('student_topic_mastery', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('topic_id')->constrained()->cascadeOnDelete();

            // 0–100 mastery score
            $table->tinyInteger('mastery_score')->default(0);
            $table->enum('mastery_level', [
                'not_started', 'weak', 'developing', 'proficient', 'mastered'
            ])->default('not_started');

            $table->unsignedSmallInteger('attempts')->default(0);
            $table->unsignedSmallInteger('correct_answers')->default(0);
            $table->timestamp('last_studied_at')->nullable();
            $table->timestamp('mastered_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'topic_id']);
            $table->index(['user_id', 'mastery_level']);
        });

        // Exam simulator sessions
        Schema::create('exam_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->enum('exam_system', [
                'GCE O Level', 'GCE A Level', 'BEPC', 'Probatoire', 'Baccalauréat'
            ]);
            $table->enum('status', ['in_progress', 'completed', 'abandoned'])->default('in_progress');
            $table->unsignedSmallInteger('total_questions')->default(0);
            $table->unsignedSmallInteger('answered')->default(0);
            $table->unsignedSmallInteger('correct')->default(0);
            $table->decimal('score_percent', 5, 2)->nullable();
            $table->unsignedInteger('time_taken_seconds')->nullable();
            $table->unsignedInteger('time_limit_seconds')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'subject_id']);
        });

        // Revision planner entries
        Schema::create('revision_plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('topic_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('notes')->nullable();
            $table->date('scheduled_date');
            $table->time('scheduled_time')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->default(60);
            $table->boolean('is_completed')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'scheduled_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revision_plan_items');
        Schema::dropIfExists('exam_sessions');
        Schema::dropIfExists('student_topic_mastery');
    }
};
