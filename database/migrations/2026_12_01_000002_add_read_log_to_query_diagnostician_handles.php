<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The Log Reader tool (read_log) belongs to the Query Diagnostician, so its
 * execution logs have an agent to point to.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->changeHandles(fn (array $handles): array => array_values(array_unique([...$handles, 'read_log'])));
    }

    public function down(): void
    {
        $this->changeHandles(fn (array $handles): array => array_values(array_diff($handles, ['read_log'])));
    }

    private function changeHandles(callable $change): void
    {
        $row = DB::table('query_diagnosticians')->where('slug', 'query-diagnostician')->first();

        if ($row === null) {
            return;
        }

        DB::table('query_diagnosticians')->where('id', $row->id)->update([
            'handles' => json_encode($change(json_decode($row->handles, true) ?? [])),
        ]);
    }
};
