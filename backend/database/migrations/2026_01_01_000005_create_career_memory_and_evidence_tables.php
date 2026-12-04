<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evidence_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('category', ['certificate', 'cv', 'project_doc', 'avatar', 'chat_attachment', 'other'])->default('other');
            $table->string('original_name');
            $table->string('disk', 30)->default('local');
            $table->string('file_path');
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size');
            $table->timestamps();

            $table->index(['user_id', 'category']);
        });

        Schema::create('memory_extractions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('source_type', ['chat', 'document', 'manual_input'])->default('manual_input');
            $table->text('raw_input');
            $table->json('extracted_payload');
            $table->string('ai_model', 80)->nullable();
            $table->boolean('is_demo_mode')->default(false);
            $table->enum('status', ['draft', 'partially_confirmed', 'confirmed', 'discarded'])->default('draft');
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('career_memories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('memory_extraction_id')->nullable()->constrained('memory_extractions')->nullOnDelete();
            $table->foreignId('evidence_file_id')->nullable()->constrained('evidence_files')->nullOnDelete();
            $table->enum('memory_type', ['skill', 'project', 'certificate', 'experience', 'achievement', 'goal'])->index();
            $table->string('title');
            $table->text('summary');
            $table->json('structured_data')->nullable();
            $table->enum('status', ['draft', 'confirmed', 'archived'])->default('draft')->index();
            $table->decimal('confidence_score', 4, 2)->default(0.85);
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('memory_confirmations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('career_memory_id')->constrained('career_memories')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('action', ['confirmed', 'edited_and_confirmed', 'rejected']);
            $table->text('notes')->nullable();
            $table->timestamp('acted_at');
            $table->timestamps();
        });

        Schema::create('career_timeline', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('career_memory_id')->nullable()->constrained('career_memories')->nullOnDelete();
            $table->string('event_type', 60);
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('event_date');
            $table->timestamps();

            $table->index(['user_id', 'event_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('career_timeline');
        Schema::dropIfExists('memory_confirmations');
        Schema::dropIfExists('career_memories');
        Schema::dropIfExists('memory_extractions');
        Schema::dropIfExists('evidence_files');
    }
};
