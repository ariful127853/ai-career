<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('evidence_file_id')->nullable()->constrained('evidence_files')->nullOnDelete();
            $table->string('title');
            $table->text('description');
            $table->string('role', 100)->nullable();
            $table->string('repo_url')->nullable();
            $table->string('live_url')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'is_featured']);
        });

        Schema::create('project_technologies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('technology_name', 80);
            $table->timestamps();

            $table->unique(['project_id', 'technology_name']);
        });

        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('evidence_file_id')->nullable()->constrained('evidence_files')->nullOnDelete();
            $table->string('title');
            $table->string('issuer');
            $table->date('issue_date');
            $table->date('expiry_date')->nullable();
            $table->string('credential_id', 120)->nullable();
            $table->string('credential_url')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'issue_date']);
        });

        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->string('issuer')->nullable();
            $table->date('achieved_at')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('research_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->string('publication_venue')->nullable();
            $table->date('published_at')->nullable();
            $table->string('doi_or_url')->nullable();
            $table->text('abstract')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('research_activities');
        Schema::dropIfExists('achievements');
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('project_technologies');
        Schema::dropIfExists('projects');
    }
};
