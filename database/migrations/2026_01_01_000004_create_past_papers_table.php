<?php
// Migration: 2026_01_01_000004_create_past_papers_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('past_papers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users');

            // Paper metadata
            $table->string('title');
            $table->enum('exam_system', [
                'GCE O Level', 'GCE A Level', 'BEPC', 'Probatoire', 'Baccalauréat'
            ]);
            $table->smallInteger('year');
            $table->enum('paper_number', ['1', '2', '3', 'Single'])->default('1');
            $table->enum('language', ['en', 'fr', 'both'])->default('en');
            $table->text('description')->nullable();

            // File storage (Cloudflare R2)
            $table->string('file_path');           // R2 object path (never public URL)
            $table->string('file_original_name');
            $table->unsignedBigInteger('file_size_bytes');
            $table->string('file_mime_type')->default('application/pdf');
            $table->string('file_disk')->default('r2');

            // Publishing
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();

            // Statistics
            $table->unsignedInteger('download_count')->default(0);
            $table->unsignedInteger('view_count')->default(0);

            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('exam_system');
            $table->index('year');
            $table->index('is_published');
            $table->index(['subject_id', 'exam_system', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('past_papers');
    }
};
