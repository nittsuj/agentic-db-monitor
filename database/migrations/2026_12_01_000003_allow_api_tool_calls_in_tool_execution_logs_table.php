<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A tool can also be run straight from the API (POST /api/tools/{tool}), with
 * no chat message behind it. Such a log has no chat_message_id; user_id says
 * whose token ran it. Chat logs keep their chat message and leave user_id null
 * (the user is reachable through the message's session).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tool_execution_logs', function (Blueprint $table) {
            $table->uuid('chat_message_id')->nullable()->change();
            $table->foreignId('user_id')->nullable()->after('chat_message_id')->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tool_execution_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
