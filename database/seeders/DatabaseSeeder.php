<?php

namespace Database\Seeders;

use App\Jobs\CollectMetrics;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            DemoSeeder::class,
            // Needs DemoSeeder's user and projects.
            ChatHistorySeeder::class,
        ]);

        // First pull now instead of waiting for the next 5-minute tick.
        CollectMetrics::dispatch();
    }
}
