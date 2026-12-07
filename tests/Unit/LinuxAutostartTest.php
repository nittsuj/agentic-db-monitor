<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\LinuxAutostart;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class LinuxAutostartTest extends TestCase
{
    private string $configHome;

    protected function setUp(): void
    {
        parent::setUp();
        $this->configHome = sys_get_temp_dir().'/autostart-test-'.uniqid();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->configHome);
        parent::tearDown();
    }

    public function test_writes_a_desktop_entry_that_runs_the_app_image(): void
    {
        $autostart = new LinuxAutostart($this->configHome, 'com.example.app', 'Agentic DB Monitor');

        $this->assertTrue($autostart->enable('/home/me/Apps/Agentic DB Monitor.AppImage'));

        $this->assertSame($this->configHome.'/autostart/com.example.app.desktop', $autostart->path());
        $entry = file_get_contents($autostart->path());
        $this->assertStringContainsString("[Desktop Entry]\n", $entry);
        $this->assertStringContainsString("Name=Agentic DB Monitor\n", $entry);
        $this->assertStringContainsString("Exec=\"/home/me/Apps/Agentic DB Monitor.AppImage\"\n", $entry);
    }

    public function test_does_nothing_without_an_executable(): void
    {
        $autostart = new LinuxAutostart($this->configHome, 'com.example.app', 'App');

        $this->assertFalse($autostart->enable(null));
        $this->assertFileDoesNotExist($autostart->path());
    }
}
