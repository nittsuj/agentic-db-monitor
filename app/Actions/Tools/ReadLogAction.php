<?php

declare(strict_types=1);

namespace App\Actions\Tools;

use InvalidArgumentException;
use SplFileObject;

/**
 * Log Reader: returns the last lines of one log file in storage/logs.
 *
 * Pure PHP file reading (SplFileObject), no shell: the file name never reaches
 * a shell command or a program call of any kind. The arguments are already validated by
 * the ToolRegistry; the path is still checked again here, so the action is safe
 * on its own (realpath must stay inside the log directory).
 */
final class ReadLogAction
{
    public function __construct(private readonly ?string $logDirectory = null) {}

    /**
     * @return array{file: string, lines_returned: int, total_lines: int, filter: ?string, lines: list<string>}
     */
    public function __invoke(string $file, int $lines = 50, ?string $filter = null): array
    {
        $path = $this->resolve($file);

        $reader = new SplFileObject($path, 'r');
        $reader->seek(PHP_INT_MAX);
        $total = $reader->key() + 1;

        // A file ending in a newline has an empty last "line"; don't count it.
        if ($total > 0 && trim((string) $reader->current()) === '') {
            $total--;
        }

        // Walk backwards a bounded window so a huge log is never loaded whole.
        $window = $filter === null ? $lines : min($total, $lines * 20);
        $start = max(0, $total - $window);

        $collected = [];
        $reader->seek($start);
        while (! $reader->eof()) {
            $line = rtrim((string) $reader->current(), "\r\n");
            $reader->next();

            if ($line === '' || ($filter !== null && stripos($line, $filter) === false)) {
                continue;
            }

            $collected[] = $line;
        }

        $collected = array_slice($collected, -$lines);

        return [
            'file' => basename($path),
            'lines_returned' => count($collected),
            'total_lines' => $total,
            'filter' => $filter,
            'lines' => $collected,
        ];
    }

    /**
     * Names of the log files the tool may read, for the model and the UI.
     *
     * @return list<string>
     */
    public function available(): array
    {
        $files = glob($this->directory().DIRECTORY_SEPARATOR.'*.log') ?: [];

        return array_values(array_map('basename', $files));
    }

    private function resolve(string $file): string
    {
        $directory = realpath($this->directory());
        $path = realpath($this->directory().DIRECTORY_SEPARATOR.$file);

        if ($directory === false || $path === false || ! is_file($path)) {
            throw new InvalidArgumentException("Log file '{$file}' does not exist. Available: ".implode(', ', $this->available()));
        }

        // Defence in depth against ../ or symlinks leaving the log directory.
        if (! str_starts_with($path, $directory.DIRECTORY_SEPARATOR)) {
            throw new InvalidArgumentException("Log file '{$file}' is outside the log directory.");
        }

        return $path;
    }

    private function directory(): string
    {
        return $this->logDirectory ?? storage_path('logs');
    }
}
