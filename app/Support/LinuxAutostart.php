<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Electron's openAtLogin does nothing on Linux, so the desktop app registers
 * itself the freedesktop way: a .desktop file in ~/.config/autostart.
 */
class LinuxAutostart
{
    public function __construct(
        private string $configHome,
        private string $appId,
        private string $appName,
    ) {}

    public static function fromEnvironment(): self
    {
        $configHome = getenv('XDG_CONFIG_HOME') ?: rtrim((string) getenv('HOME'), '/').'/.config';

        return new self($configHome, (string) config('nativephp.app_id'), (string) config('app.name'));
    }

    /**
     * Writes the entry for the given executable. Returns false when there is
     * nothing to register, such as in `native:dev`, where no AppImage exists.
     */
    public function enable(?string $executable): bool
    {
        if ($executable === null || $executable === '') {
            return false;
        }

        $directory = $this->configHome.'/autostart';

        if (! is_dir($directory) && ! @mkdir($directory, 0755, true) && ! is_dir($directory)) {
            return false;
        }

        $entry = implode("\n", [
            '[Desktop Entry]',
            'Type=Application',
            'Name='.$this->appName,
            'Exec="'.str_replace('"', '\\"', $executable).'"',
            'Terminal=false',
            'X-GNOME-Autostart-enabled=true',
            '',
        ]);

        return file_put_contents($this->path(), $entry) !== false;
    }

    public function path(): string
    {
        return $this->configHome.'/autostart/'.$this->appId.'.desktop';
    }
}
