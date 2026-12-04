<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cv_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title')->default('Primary CV');
            $table->string('template_name', 60)->default('modern-clean');
            $table->text('professional_summary')->nullable();
            $table->boolean('is_default')->default(true);
            $table->timestamps();

            $table->index(['user_id', 'is_default']);
        });

        Schema::create('cv_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cv_profile_id')->constrained('cv_profiles')->cascadeOnDelete();
            $table->foreignId('evidence_file_id')->nullable()->constrained('evidence_files')->nullOnDelete();
            $table->unsignedSmallInteger('version_number')->default(1);
            $table->json('snapshot_data');
            $table->string('target_role')->nullable();
            $table->timestamps();

            $table->unique(['cv_profile_id', 'version_number']);
        });

        Schema::create('portfolios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('tagline')->nullable();
            $table->string('theme', 60)->default('indigo-slate');
            $table->boolean('is_public')->default(true);
            $table->timestamps();
        });

        Schema::create('portfolio_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_id')->constrained('portfolios')->cascadeOnDelete();
            $table->enum('section_type', ['about', 'skills', 'projects', 'certificates', 'experience', 'research', 'contact'])->default('about');
            $table->string('title');
            $table->json('content')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();

            $table->index(['portfolio_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolio_sections');
        Schema::dropIfExists('portfolios');
        Schema::dropIfExists('cv_versions');
        Schema::dropIfExists('cv_profiles');
    }
};
