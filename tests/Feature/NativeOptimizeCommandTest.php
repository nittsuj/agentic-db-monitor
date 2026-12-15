<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Console\Commands\NativeOptimizeCommand;
use Illuminate\Foundation\Console\OptimizeCommand;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class NativeOptimizeCommandTest extends TestCase
{
    protected function tearDown(): void
    {
        File::delete(storage_path('framework/native-optimize.stamp'));

        parent::tearDown();
    }

    private function command(): NativeOptimizeCommand
    {
        $command = $this->app->make(OptimizeCommand::class);
        $this->assertInstanceOf(NativeOptimizeCommand::class, $command);

        return $command;
    }

    public function test_artisan_optimize_resolves_to_the_native_aware_command(): void
    {
        $this->assertInstanceOf(NativeOptimizeCommand::class, Artisan::all()['optimize']);
    }

    public function test_outside_nativephp_every_task_runs(): void
    {
        config(['nativephp-internal.running' => false]);

        $tasks = $this->command()->optimizeTasks();

        $this->assertArrayHasKey('config', $tasks);
        $this->assertArrayHasKey('views', $tasks);
    }

    public function test_inside_nativephp_build_tasks_run_once_per_build(): void
    {
        config(['nativephp-internal.running' => true]);
        $command = $this->command();

        // First launch of a build: no stamp yet, so everything runs.
        $this->assertTrue($command->needsFullOptimize());
        $this->assertArrayHasKey('views', $command->optimizeTasks());

        File::ensureDirectoryExists(dirname($command->stampPath()));
        File::put($command->stampPath(), $command->buildFingerprint());

        // Later launches of the same build keep the per-launch caches only.
        $this->assertFalse($command->needsFullOptimize());
        $tasks = $command->optimizeTasks();
        $this->assertSame(['config', 'events', 'routes'], array_values(array_intersect(array_keys($tasks), ['config', 'events', 'routes'])));

        foreach (NativeOptimizeCommand::BUILD_TASKS as $key) {
            $this->assertArrayNotHasKey($key, $tasks);
        }

        // A different build (here: another version) runs everything again.
        config(['nativephp.version' => 'next']);
        $this->assertTrue($command->needsFullOptimize());
        $this->assertArrayHasKey('views', $command->optimizeTasks());
    }
}
