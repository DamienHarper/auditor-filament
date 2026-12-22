<?php

declare(strict_types=1);

namespace DH\AuditorFilament\Tests\Fixtures;

use DH\AuditorFilament\AuditorPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * The panel "admin", as "php artisan filament:install --panels" writes it, with the plugin.
 */
final class AdminPanelProvider extends PanelProvider
{
    /**
     * @var null|\Closure(AuditorPlugin): AuditorPlugin options of the plugin
     */
    public static ?\Closure $plugin = null;

    public function panel(Panel $panel): Panel
    {
        $plugin = AuditorPlugin::make();

        return $panel
            ->default()
            ->id('admin')
            // before the path of the panel: the order does not matter
            ->plugin(self::$plugin instanceof \Closure ? (self::$plugin)($plugin) : $plugin)
            ->path('admin')
            ->login()
            ->pages([Dashboard::class])
            ->resources([PostResource::class])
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
            ->authMiddleware([Authenticate::class])
        ;
    }
}
