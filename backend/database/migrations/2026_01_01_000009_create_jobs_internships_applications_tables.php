<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('company');
            $table->string('location');
            $table->enum('employment_type', ['full_time', 'part_time', 'contract', 'remote'])->default('full_time');
            $table->string('salary_range')->nullable();
            $table->text('description');
            $table->string('apply_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'employment_type']);
        });

        Schema::create('job_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills')->cascadeOnDelete();
            $table->unsignedTinyInteger('required_level')->default(65);
            $table->timestamps();

            $table->unique(['job_id', 'skill_id']);
        });

        Schema::create('job_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->decimal('match_percentage', 5, 2);
            $table->json('matched_skills')->nullable();
            $table->json('missing_skills')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'job_id']);
        });

        Schema::create('internships', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('company');
            $table->string('location');
            $table->unsignedTinyInteger('duration_months')->default(3);
            $table->string('stipend')->nullable();
            $table->text('description');
            $table->date('deadline')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('job_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('job_id')->nullable()->constrained('jobs')->nullOnDelete();
            $table->foreignId('internship_id')->nullable()->constrained('internships')->nullOnDelete();
            $table->foreignId('cv_version_id')->nullable()->constrained('cv_versions')->nullOnDelete();
            $table->enum('status', ['saved', 'applied', 'interviewing', 'offered', 'rejected'])->default('applied');
            $table->text('notes')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('interview_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('job_application_id')->nullable()->constrained('job_applications')->nullOnDelete();
            $table->string('company');
            $table->string('role_title');
            $table->dateTime('scheduled_at');
            $table->enum('interview_type', ['phone', 'technical', 'behavioral', 'final'])->default('technical');
            $table->enum('outcome', ['pending', 'passed', 'failed', 'cancelled'])->default('pending');
            $table->text('feedback_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interview_records');
        Schema::dropIfExists('job_applications');
        Schema::dropIfExists('internships');
        Schema::dropIfExists('job_matches');
        Schema::dropIfExists('job_skills');
        Schema::dropIfExists('jobs');
    }
};
