<?php

declare(strict_types=1);

namespace DH\AuditorFilament\Tests\Fixtures;

use Filament\PanelRegistry;
use Illuminate\Support\ServiceProvider;

/**
 * A provider booted between auditor-laravel and Filament, whose translations or views the panels may use.
 */
final class FirstServiceProvider extends ServiceProvider
{
    public static bool $isBootedBeforeThePanels = false;

    public function boot(): void
    {
        self::$isBootedBeforeThePanels = !$this->app->resolved(PanelRegistry::class);
    }
}
