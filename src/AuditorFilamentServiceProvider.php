<?php

declare(strict_types=1);

namespace DH\AuditorFilament;

use DH\AuditorFilament\Livewire\History;
use DH\AuditorFilament\Tests\AuditorPluginTest;
use DH\AuditorLaravel\AuditorServiceProvider;
use Filament\FilamentServiceProvider;
use Filament\PanelRegistry;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Foundation\Application;
use Illuminate\Support\Arr;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * @see AuditorPluginTest
 */
final class AuditorFilamentServiceProvider extends ServiceProvider
{
    #[\Override]
    public function register(): void
    {
        // the panels are read when Filament does, not sooner: they may need what the packages booted before it set up
        // (translations, views…). The routes of the viewer wait for them, whatever the order of the providers
        $this->app->booting(static function (Application $app): void {
            // the providers, or the ones an application extends them with
            $auditor = Arr::first($app->getProviders(AuditorServiceProvider::class));
            $filament = Arr::first($app->getProviders(FilamentServiceProvider::class));
            if (!$auditor instanceof AuditorServiceProvider || !$filament instanceof FilamentServiceProvider) {
                return;
            }

            $auditor->deferRoutes();
            $filament->booting(static function () use ($app, $auditor): void {
                $config = $app->make(Repository::class);
                $config->set('auditor.viewer', ViewerConfigurator::configure($app->make(PanelRegistry::class)->all(), $config->get('auditor.viewer')));
                $auditor->loadRoutes();
            });
        });
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'auditor-filament');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'auditor-filament');

        $this->publishes([
            __DIR__.'/../resources/views' => $this->app->resourcePath('views/vendor/auditor-filament'),
        ], 'auditor-filament-views');
        $this->publishes([
            __DIR__.'/../lang' => $this->app->langPath('vendor/auditor-filament'),
        ], 'auditor-filament-translations');

        Livewire::component(History::NAME, History::class);
    }
}
