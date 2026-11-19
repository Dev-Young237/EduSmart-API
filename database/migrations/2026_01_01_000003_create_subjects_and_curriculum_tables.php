<?php
// Migration: 2026_01_01_000003_create_subjects_and_curriculum_tables.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Subjects (Mathematics, Physics, Literature, etc.)
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('name_en');           // English name
            $table->string('name_fr');           // French name
            $table->string('slug')->unique();
            $table->enum('education_system', ['Anglophone', 'Francophone', 'Both'])->default('Both');
            $table->json('applicable_levels');   // ["GCE O Level", "GCE A Level"] etc.
            $table->string('color', 7)->default('#3478f6'); // Hex color for UI
            $table->string('icon')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index('education_system');
            $table->index('is_active');
        });

        // Curriculum chapters within a subject
        Schema::create('chapters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->string('name_en');
            $table->string('name_fr');
            $table->string('slug');
            $table->json('applicable_levels')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['subject_id', 'slug']);
            $table->index('subject_id');
        });

        // Topics within chapters (granular for Mastery Map)
        Schema::create('topics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chapter_id')->constrained()->cascadeOnDelete();
            $table->string('name_en');
            $table->string('name_fr');
            $table->string('slug');
            $table->text('description_en')->nullable();
            $table->text('description_fr')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['chapter_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topics');
        Schema::dropIfExists('chapters');
        Schema::dropIfExists('subjects');
    }
};
