<?php

declare(strict_types=1);

namespace DH\AuditorFilament;

use DH\Auditor\Auditor;
use DH\AuditorFilament\Support\Translation;
use DH\AuditorFilament\Tests\AuditorPluginTest;
use DH\AuditorLaravel\Http\Middleware\AuthorizeViewer;
use Filament\Contracts\Plugin;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\Support\Concerns\EvaluatesClosures;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Container\Container;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

use function Filament\Support\original_request;

/**
 * Shows the audit log viewer of auditor-laravel in a Filament panel, with an item in its navigation, and loads the
 * assets that HistoryEntry and HistoryAction need:
 *
 *     $panel->plugin(AuditorPlugin::make()->navigationGroup('Administration'))
 *
 * The viewer has one URL, so that one panel shows it: the plugin of the other panels calls viewer(false).
 *
 * @see AuditorPluginTest
 */
final class AuditorPlugin implements Plugin
{
    use EvaluatesClosures;

    public const string ID = 'auditor';

    private bool $hasViewer = true;

    private string $path = 'audit';

    private bool|\Closure $hasNavigation = true;

    private \Closure|string|null $navigationLabel = null;

    private \Closure|string|\UnitEnum|null $navigationGroup = null;

    private \BackedEnum|\Closure|Htmlable|string|null $navigationIcon = Heroicon::OutlinedClock;

    private \Closure|int|null $navigationSort = null;

    public static function make(): self
    {
        return new self();
    }

    public function getId(): string
    {
        return self::ID;
    }

    /**
     * Whether this panel shows the viewer (it does by default).
     */
    public function viewer(bool $condition = true): self
    {
        $this->hasViewer = $condition;

        return $this;
    }

    /**
     * Path of the viewer under the one of the panel: "audit" by default, /admin/audit in the panel "admin".
     */
    public function path(string $path): self
    {
        $this->path = $path;

        return $this;
    }

    /**
     * Whether the navigation of the panel has an item for the viewer.
     */
    public function navigation(bool|\Closure $condition = true): self
    {
        $this->hasNavigation = $condition;

        return $this;
    }

    public function navigationLabel(\Closure|string|null $label): self
    {
        $this->navigationLabel = $label;

        return $this;
    }

    public function navigationGroup(\Closure|string|\UnitEnum|null $group): self
    {
        $this->navigationGroup = $group;

        return $this;
    }

    public function navigationIcon(\BackedEnum|\Closure|Htmlable|string|null $icon): self
    {
        $this->navigationIcon = $icon;

        return $this;
    }

    public function navigationSort(\Closure|int|null $sort): self
    {
        $this->navigationSort = $sort;

        return $this;
    }

    public function hasViewer(): bool
    {
        return $this->hasViewer;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function register(Panel $panel): void
    {
        $panel->renderHook(PanelsRenderHook::STYLES_AFTER, static fn (): View => view('auditor-filament::assets'));

        if (!$this->hasViewer) {
            return;
        }

        $panel->navigationItems([
            NavigationItem::make($this->navigationLabel ?? static fn (): string => Translation::get('navigation'))
                ->key(self::ID)
                ->group($this->navigationGroup)
                ->icon($this->navigationIcon)
                ->sort($this->navigationSort)
                ->url(static fn (): string => route('auditor.index'))
                ->isActiveWhen(static fn (): bool => original_request()->routeIs('auditor.*'))
                ->visible(fn (): bool => (bool) $this->evaluate($this->hasNavigation) && Route::has('auditor.index') && self::canOpenTheViewer()),
        ]);
    }

    public function boot(Panel $panel): void {}

    /**
     * The rules of the viewer: auditor enabled, and the "viewAudit" gate when the application defines it.
     */
    private static function canOpenTheViewer(): bool
    {
        return Container::getInstance()->make(Auditor::class)->getConfiguration()->enabled
            && (!Gate::has(AuthorizeViewer::ABILITY) || Gate::allows(AuthorizeViewer::ABILITY));
    }
}
