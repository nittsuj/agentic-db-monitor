<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Pages\Ringkasan;
use App\Filament\Widgets\AppStatsOverview;
use App\Filament\Widgets\RecentActionsTable;
use App\Filament\Widgets\TopToolsChart;
use App\Http\Middleware\AuthenticatePanel;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * The "Ringkasan" admin overview at /panel: app-wide counts, the most used
 * tools and the latest SQL actions. It has no login page of its own; guests
 * are sent to the app's /login (AuthenticatePanel).
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            // Not "admin": the app keeps /admin/... for its own pages.
            ->path('panel')
            ->brandName('Agentic DB Monitor')
            ->colors([
                'primary' => Color::Indigo,
            ])
            ->pages([
                Ringkasan::class,
            ])
            ->widgets([
                AppStatsOverview::class,
                TopToolsChart::class,
                RecentActionsTable::class,
            ])
            ->navigationItems([
                NavigationItem::make('Kembali ke aplikasi')
                    ->url('/dashboard')
                    ->icon('heroicon-o-arrow-left'),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                AuthenticatePanel::class,
            ], isPersistent: true);
    }
}
