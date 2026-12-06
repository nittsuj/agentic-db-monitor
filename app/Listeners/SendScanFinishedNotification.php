<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\ScanStatus;
use App\Events\ScanFinished;
use Native\Desktop\Facades\Notification;

/**
 * Shows a native OS notification, with the system sound, when a background
 * scan ends. Does nothing outside the desktop app, where there is no
 * Electron process to show it.
 */
class SendScanFinishedNotification
{
    public function handle(ScanFinished $event): void
    {
        if (! config('nativephp-internal.running')) {
            return;
        }

        $run = $event->run;
        $project = $run->project?->name ?? 'database';

        [$title, $message] = $run->status === ScanStatus::Done
            ? ['Scan selesai', sprintf('%s: %d tabel dipindai, %d bermasalah.', $project, $run->processed, count($run->findings ?? []))]
            : ['Scan gagal', sprintf('%s: %s', $project, $run->error)];

        Notification::title($title)->message($message)->show();
    }
}
