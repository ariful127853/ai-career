<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('careers', function (Blueprint $table) {
            $table->id();
            $table->string('title')->unique();
            $table->string('slug')->unique();
            $table->string('industry');
            $table->text('description');
            $table->unsignedInteger('avg_salary_usd')->nullable();
            $table->enum('demand_level', ['low', 'moderate', 'high', 'very_high'])->default('high');
            $table->timestamps();
        });

        Schema::create('career_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('career_id')->constrained('careers')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills')->cascadeOnDelete();
            $table->unsignedTinyInteger('required_level')->default(70); // 1-100
            $table->enum('importance', ['core', 'recommended', 'optional'])->default('core');
            $table->timestamps();

            $table->unique(['career_id', 'skill_id']);
        });

        Schema::create('career_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('career_id')->constrained('careers')->cascadeOnDelete();
            $table->decimal('match_score', 5, 2); // 0-100
            $table->text('rationale')->nullable();
            $table->boolean('is_target')->default(false);
            $table->timestamp('generated_at');
            $table->timestamps();

            $table->unique(['user_id', 'career_id']);
            $table->index(['user_id', 'match_score']);
        });

        Schema::create('skill_gaps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('career_id')->constrained('careers')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills')->cascadeOnDelete();
            $table->unsignedTinyInteger('current_level')->default(0);
            $table->unsignedTinyInteger('target_level')->default(75);
            $table->unsignedTinyInteger('gap_score')->default(75);
            $table->enum('priority', ['low', 'medium', 'high', 'critical'])->default('high');
            $table->enum('status', ['open', 'in_progress', 'resolved'])->default('open');
            $table->timestamps();

            $table->unique(['user_id', 'career_id', 'skill_id']);
        });

        Schema::create('roadmaps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('career_id')->nullable()->constrained('careers')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('progress_percentage')->default(0);
            $table->enum('status', ['active', 'completed', 'paused'])->default('active');
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('roadmap_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('roadmap_id')->constrained('roadmaps')->cascadeOnDelete();
            $table->foreignId('skill_id')->nullable()->constrained('skills')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('step_order')->default(1);
            $table->unsignedSmallInteger('estimated_hours')->default(10);
            $table->enum('status', ['pending', 'in_progress', 'completed'])->default('pending');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['roadmap_id', 'step_order']);
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('skill_id')->nullable()->constrained('skills')->nullOnDelete();
            $table->string('title');
            $table->string('provider');
            $table->string('url')->nullable();
            $table->enum('level', ['beginner', 'intermediate', 'advanced'])->default('beginner');
            $table->unsignedSmallInteger('duration_hours')->default(10);
            $table->boolean('is_free')->default(false);
            $table->timestamps();
        });

        Schema::create('student_courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->enum('status', ['saved', 'in_progress', 'completed'])->default('saved');
            $table->unsignedTinyInteger('progress_percentage')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'course_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_courses');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('roadmap_steps');
        Schema::dropIfExists('roadmaps');
        Schema::dropIfExists('skill_gaps');
        Schema::dropIfExists('career_recommendations');
        Schema::dropIfExists('career_skills');
        Schema::dropIfExists('careers');
    }
};
