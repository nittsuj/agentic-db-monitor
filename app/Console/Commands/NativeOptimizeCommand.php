<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Foundation\Console\OptimizeCommand;
use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\SplFileInfo;

/**
 * NativePHP runs `artisan optimize` on every launch of the desktop app, before
 * the window opens. The view step clears and recompiles every Blade view
 * (app, Flux, Livewire, Filament) and the Filament and icon steps rescan their
 * sources, which costs most of the startup time and CPU.
 *
 * The config cache has to be rebuilt each launch (it holds that launch's API
 * port and secret), but views, Filament components and icons only change when
 * the app itself changes. So inside NativePHP the full set runs once per build
 * and later launches cache only config, events and routes. Views still compile
 * lazily, and Blade recompiles any view whose source is newer than its cache.
 */
class NativeOptimizeCommand extends OptimizeCommand
{
    /**
     * Tasks that only depend on what was shipped, not on the launch.
     */
    public const BUILD_TASKS = ['views', 'filament', 'blade-icons'];

    public function handle()
    {
        $full = $this->needsFullOptimize();

        parent::handle();

        if ($full && $this->runningNatively()) {
            File::ensureDirectoryExists(dirname($this->stampPath()));
            File::put($this->stampPath(), $this->buildFingerprint());
        }
    }

    /**
     * @return array<string, string>
     */
    protected function getOptimizeTasks()
    {
        $tasks = parent::getOptimizeTasks();

        if ($this->needsFullOptimize()) {
            return $tasks;
        }

        return array_diff_key($tasks, array_flip(self::BUILD_TASKS));
    }

    /**
     * @return array<string, string>
     */
    public function optimizeTasks(): array
    {
        return $this->getOptimizeTasks();
    }

    public function needsFullOptimize(): bool
    {
        if (! $this->runningNatively()) {
            return true;
        }

        $stamp = $this->stampPath();

        return ! is_file($stamp) || File::get($stamp) !== $this->buildFingerprint();
    }

    /**
     * Changes whenever a new build is installed: the app version, the
     * dependency set, or the Filament classes that the component cache lists.
     */
    public function buildFingerprint(): string
    {
        $parts = [(string) config('nativephp.version')];

        foreach (['composer.lock', 'bootstrap/providers.php'] as $file) {
            $path = base_path($file);
            $parts[] = $file.':'.(is_file($path) ? filesize($path).'@'.filemtime($path) : '-');
        }

        foreach ([app_path('Filament'), app_path('Providers/Filament')] as $dir) {
            if (! is_dir($dir)) {
                continue;
            }

            $files = collect(File::allFiles($dir))
                ->map(fn (SplFileInfo $file): string => $file->getRelativePathname().':'.$file->getSize().'@'.$file->getMTime())
                ->sort()
                ->implode('|');

            $parts[] = $dir.'='.$files;
        }

        return hash('sha256', implode("\n", $parts));
    }

    public function stampPath(): string
    {
        return storage_path('framework/native-optimize.stamp');
    }

    protected function runningNatively(): bool
    {
        return (bool) config('nativephp-internal.running', false);
    }
}
