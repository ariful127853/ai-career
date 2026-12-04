<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('chat_conversations', 'summary')) {
            Schema::table('chat_conversations', function (Blueprint $table) {
                $table->text('summary')->nullable()->after('context_type');
            });
        }

        if (! Schema::hasColumn('chat_messages', 'user_id')) {
            Schema::table('chat_messages', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->after('chat_conversation_id')->constrained('users')->cascadeOnDelete();
                $table->index(['user_id', 'created_at'], 'idx_chat_messages_user_created');
            });

            DB::statement('UPDATE chat_messages SET user_id = (SELECT user_id FROM chat_conversations WHERE chat_conversations.id = chat_messages.chat_conversation_id) WHERE user_id IS NULL');
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('chat_messages', 'user_id')) {
            Schema::table('chat_messages', function (Blueprint $table) {
                $table->dropIndex('idx_chat_messages_user_created');
                $table->dropConstrainedForeignId('user_id');
            });
        }

        if (Schema::hasColumn('chat_conversations', 'summary')) {
            Schema::table('chat_conversations', function (Blueprint $table) {
                $table->dropColumn('summary');
            });
        }
    }
};
