# ADR 0009: NativePHP (Electron) for Desktop Distribution

## Status
**Accepted**

## Context & Problem Statement
The course requires an installable desktop build made with `php artisan native:build`, with bonus points for a tray menu, native notifications and auto-start. The app is already a Laravel app (ADR 0002).

## Options Considered
1. **Tauri:** Small binaries, but needs a separate PHP server bundled and managed by hand.
2. **PWA:** No installer and no tray, notifications or auto-start on the desktop.
3. **Docker only:** Not a desktop app; requires Docker on the user's machine.
4. **NativePHP Desktop (Electron):** Bundles PHP and the Laravel app, starts the queue worker, and exposes windows, menu bar, notifications and login items from PHP.

## Decision Outcome
**Chosen Option: NativePHP Desktop**
`NativeAppServiceProvider` opens the main window on the chat page (1280×820), adds a menu-bar menu with routes to each page, and enables auto-start. Electron's `openAtLogin` does nothing on Linux, so `LinuxAutostart` writes an XDG `.desktop` file instead. The auto-updater is off by default. Builds are made per platform and architecture (for example `native:build linux x64`).

## Consequences
### Positive
- **Same code, desktop and web:** no fork of the UI.
- **Native features from PHP:** tray, notifications and auto-start without JavaScript glue.
### Negative
- **Large installer:** Electron and PHP add well over 100 MB.
- **Platform gaps:** Linux auto-start and dock behaviour need custom handling.
