<?php

namespace App\Providers;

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
            ->tooltip(config('app.name'))
            ->withContextMenu(Menu::make(
                Menu::route(route('chat'), 'Chat'),
                Menu::route(route('dashboard'), 'Dashboard'),
                Menu::route(route('scan'), 'Scan database'),
                Menu::route(route('approvals'), 'Approvals'),
                Menu::separator(),
                Menu::quit(),
            ));

        // Start with the OS after login.
        App::openAtLogin(true);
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
