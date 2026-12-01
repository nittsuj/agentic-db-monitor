<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The IP address of the user whose prompt made the assistant call the tool.
 * Nullable: calls made outside a web request (the eval command) have none.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tool_execution_logs', function (Blueprint $table) {
            $table->string('ip_address', 45)->nullable()->after('duration_ms');
        });
    }

    public function down(): void
    {
        Schema::table('tool_execution_logs', function (Blueprint $table) {
            $table->dropColumn('ip_address');
        });
    }
};
