<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ScanStatus;
use App\Events\ScanFinished;
use App\Jobs\ScanDatabase;
use App\Listeners\SendScanFinishedNotification;
use App\Models\ScanRun;
use App\Services\Database\TargetConnectionManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Mockery;
use Native\Desktop\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

class ScanFinishedNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_failed_scan_fires_scan_finished(): void
    {
        Event::fake([ScanFinished::class]);
        $run = ScanRun::factory()->create();

        $manager = Mockery::mock(TargetConnectionManager::class);
        $manager->shouldReceive('connectionName')->andReturn('target_x');
        $manager->shouldReceive('connect')->andThrow(new RuntimeException('Connection refused'));
        $manager->shouldReceive('purge');

        (new ScanDatabase($run->id))->handle($manager);

        Event::assertDispatched(ScanFinished::class, fn (ScanFinished $e) => $e->run->is($run));
    }

    public function test_a_skipped_scan_does_not_fire_scan_finished(): void
    {
        Event::fake([ScanFinished::class]);
        $run = ScanRun::factory()->create(['status' => ScanStatus::Done]);

        (new ScanDatabase($run->id))->handle(Mockery::mock(TargetConnectionManager::class));

        Event::assertNotDispatched(ScanFinished::class);
    }

    public function test_the_listener_is_registered(): void
    {
        Event::fake();

        Event::assertListening(ScanFinished::class, SendScanFinishedNotification::class);
    }

    public function test_no_notification_outside_the_desktop_app(): void
    {
        config(['nativephp-internal.running' => false]);
        Notification::shouldReceive('title')->never();

        (new SendScanFinishedNotification)->handle(new ScanFinished(ScanRun::factory()->create()));
    }

    public function test_a_done_scan_shows_a_native_notification(): void
    {
        config(['nativephp-internal.running' => true]);
        $run = ScanRun::factory()->create([
            'status' => ScanStatus::Done,
            'processed' => 12,
            'findings' => [['table' => 'users', 'issues' => ['x']]],
        ]);

        Notification::shouldReceive('title')->once()->with('Scan selesai')->andReturnSelf();
        Notification::shouldReceive('message')->once()
            ->with(Mockery::pattern('/12 tabel dipindai, 1 bermasalah/'))->andReturnSelf();
        Notification::shouldReceive('show')->once();

        (new SendScanFinishedNotification)->handle(new ScanFinished($run));
    }

    public function test_a_failed_scan_notification_carries_the_error(): void
    {
        config(['nativephp-internal.running' => true]);
        $run = ScanRun::factory()->create(['status' => ScanStatus::Failed, 'error' => 'Connection refused']);

        Notification::shouldReceive('title')->once()->with('Scan gagal')->andReturnSelf();
        Notification::shouldReceive('message')->once()
            ->with(Mockery::pattern('/Connection refused/'))->andReturnSelf();
        Notification::shouldReceive('show')->once();

        (new SendScanFinishedNotification)->handle(new ScanFinished($run));
    }
}
