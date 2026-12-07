<?php

namespace App\Providers;

use App\Support\LinuxAutostart;
use Native\Desktop\Contracts\ProvidesPhpIni;
use Native\Desktop\Facades\App;
use Native\Desktop\Facades\Menu;
use Native\Desktop\Facades\MenuBar;
use Native\Desktop\Facades\Window;

class NativeAppServiceProvider implements ProvidesPhpIni
{
    /**
     * Executed once the native application has been booted.
     */
    public function boot(): void
    {
        Window::open()
            ->title(config('app.name'))
            ->route('chat')
            ->width(1280)
            ->height(820)
            ->minWidth(960)
            ->minHeight(640)
            ->rememberState();

        // Tray icon with shortcuts to the main pages. Each item opens its
        // page in the main window.
        MenuBar::create()
            ->onlyShowContextMenu()
            // Keep the dock icon: hiding it calls app.dock, which exists only
            // on macOS and throws on Linux and Windows.
            ->showDockIcon()
            ->icon(public_path('menuBarIcon.png'))
            ->tooltip(config('app.name'))
            ->withContextMenu(Menu::make(
                Menu::route('chat', 'Chat'),
                Menu::route('dashboard', 'Dashboard'),
                Menu::route('scan', 'Scan database'),
                Menu::route('approvals', 'Approvals'),
                Menu::separator(),
                Menu::quit(),
            ));

        // Start with the OS after login. Electron handles macOS and Windows;
        // on Linux it does nothing, so write the autostart entry ourselves.
        // APPIMAGE is the path of the running AppImage, set by its runtime.
        if (PHP_OS_FAMILY === 'Linux') {
            LinuxAutostart::fromEnvironment()->enable(getenv('APPIMAGE') ?: null);
        } else {
            App::openAtLogin(true);
        }
    }

    /**
     * Return an array of php.ini directives to be set.
     */
    public function phpIni(): array
    {
        return [
            'memory_limit' => '512M',
        ];
    }
}
