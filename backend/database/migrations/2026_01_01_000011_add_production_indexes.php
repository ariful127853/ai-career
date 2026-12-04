<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('career_memories', function (Blueprint $table) {
            $table->index(['user_id', 'memory_type', 'status'], 'idx_career_memories_user_type_status');
        });

        Schema::table('job_applications', function (Blueprint $table) {
            $table->index(['user_id', 'created_at'], 'idx_job_applications_user_created');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->index(['user_id', 'created_at'], 'idx_notifications_user_created');
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex('idx_notifications_user_created');
        });

        Schema::table('job_applications', function (Blueprint $table) {
            $table->dropIndex('idx_job_applications_user_created');
        });

        Schema::table('career_memories', function (Blueprint $table) {
            $table->dropIndex('idx_career_memories_user_type_status');
        });
    }
};
