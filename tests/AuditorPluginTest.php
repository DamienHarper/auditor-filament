<?php

declare(strict_types=1);

namespace DH\AuditorFilament\Tests;

use DH\Auditor\Auditor;
use DH\AuditorFilament\AuditorFilamentServiceProvider;
use DH\AuditorFilament\AuditorPlugin;
use DH\AuditorFilament\Tests\Fixtures\AdminPanelProvider;
use DH\AuditorFilament\Tests\Fixtures\FirstServiceProvider;
use DH\AuditorFilament\Tests\Fixtures\Post;
use DH\AuditorFilament\ViewerPage;
use Dom\HTMLDocument;
use Illuminate\Foundation\Application;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Small;

/**
 * The viewer of auditor-laravel in a panel.
 *
 * @internal
 */
#[Small]
#[CoversClass(AuditorPlugin::class)]
#[CoversClass(AuditorFilamentServiceProvider::class)]
#[CoversClass(ViewerPage::class)]
final class AuditorPluginTest extends TestCase
{
    private const string POST = 'DH-AuditorFilament-Tests-Fixtures-Post';

    public function testEveryPageOfTheViewerIsInThePanel(): void
    {
        $this->login();
        $post = $this->createPost();
        $rows = DB::table('posts_audit')->orderBy('id')->get(['id', 'transaction_id']);

        foreach ([
            '/admin/audit',
            '/admin/audit/'.self::POST,
            '/admin/audit/'.self::POST.'/'.$post->id,
            '/admin/audit/'.self::POST.'/'.$post->id.'/revisions',
            '/admin/audit/'.self::POST.'/'.$post->id.'/compare?from='.$rows[0]->id.'&to='.$rows[1]->id,
            '/admin/audit/transaction/'.$rows[0]->transaction_id,
            '/admin/audit/user/1',
        ] as $uri) {
            $document = $this->document($this->get($uri)->assertOk());

            $this->one($document, '#fi-main-content [data-dh-auditor-viewer]');
            $this->assertNotCount(0, $document->querySelectorAll('.fi-sidebar'), 'The navigation of the panel.');
            $this->assertCount(0, $document->querySelectorAll('[data-dh-auditor-theme-toggle]'), 'Not the layout of the viewer.');
            $this->assertSame(['Audit log'], $this->activeItems($document), $uri);
        }
    }

    public function testThePageHasTheTitleOfTheViewer(): void
    {
        $this->login();
        $post = $this->createPost();
        $post->update(['title' => 'Tom & Jerry']);

        $document = $this->document($this->get('/admin/audit/'.self::POST.'/'.$post->id)->assertOk());

        $this->assertMatchesRegularExpression('/^\s*\S.*\s+- Laravel\s*$/s', $document->title);
        $this->assertStringNotContainsString('&amp;', $document->title);
        $this->assertMatchesRegularExpression('/^\s*Audit log\s+- Laravel\s*$/s', $this->document($this->get('/admin/audit')->assertOk())->title);
        $this->assertSame('Tom & "Jerry"', new ViewerPage('Tom &amp; &quot;Jerry&quot;')->getTitle());
        $this->assertSame('List‹String>', strip_tags(new ViewerPage('List&lt;String&gt;')->getTitle()), 'The layout drops the tags.');
    }

    public function testAGuestIsSentToTheLoginPageOfThePanel(): void
    {
        $this->get('/admin/audit')->assertRedirect('/admin/login');
        $this->get('/admin/audit/export?format=csv')->assertRedirect('/admin/login');
    }

    #[DefineEnvironment('enableTheViewer')]
    public function testTheViewerIsNotWhereItIsWithoutPanel(): void
    {
        $this->login();

        $this->get('/audit')->assertNotFound();
        $this->get('/admin/audit')->assertOk();
    }

    public function testTheViewAuditGateGuardsTheViewerAndItsNavigationItem(): void
    {
        $this->login();
        $this->assertContains('Audit log', $this->items($this->document($this->get('/admin')->assertOk())));

        Gate::define('viewAudit', static fn (): bool => false);
        $this->get('/admin/audit')->assertForbidden();
        $this->assertNotContains('Audit log', $this->items($this->document($this->get('/admin')->assertOk())));

        Gate::define('viewAudit', static fn (): bool => true);
        $this->get('/admin/audit')->assertOk();
        $this->assertContains('Audit log', $this->items($this->document($this->get('/admin')->assertOk())));
    }

    public function testTheNavigationItemIsHiddenWhileAuditorIsDisabled(): void
    {
        $this->login();
        $this->app->make(Auditor::class)->getConfiguration()->disable();

        $this->assertNotContains('Audit log', $this->items($this->document($this->get('/admin')->assertOk())));
    }

    public function testThePanelWorksWithRoutesCachedBeforeTheViewer(): void
    {
        $this->login();
        $routes = new RouteCollection();
        foreach (Route::getRoutes()->getRoutes() as $route) {
            if (!str_starts_with((string) $route->getName(), 'auditor.')) {
                $routes->add($route);
            }
        }

        Route::setRoutes($routes);

        $this->assertNotContains('Audit log', $this->items($this->document($this->get('/admin')->assertOk())));
        $history = $this->one($this->document($this->get('/admin/posts/'.$this->createPost()->id)->assertOk()), '[data-dh-auditor-history]');
        $this->assertCount(0, $history->querySelectorAll('a[href*="/audit/"]'), 'Without links to the viewer.');
    }

    public function testThePanelsAreReadWhenFilamentDoes(): void
    {
        $this->assertTrue(FirstServiceProvider::$isBootedBeforeThePanels);
    }

    #[DefineEnvironment('customizeTheNavigation')]
    public function testTheNavigationItemIsConfigurable(): void
    {
        $this->login();

        $document = $this->document($this->get('/admin')->assertOk());

        $this->assertContains('Changes', $this->items($document));
        $group = $this->one($document, '[data-group-label="Administration"]');
        $this->assertStringContainsString('Changes', (string) $group->textContent);
        $this->assertStringContainsString('/admin/history/of-changes', (string) $group->querySelector('a')?->getAttribute('href'));
        $this->get('/admin/history/of-changes')->assertOk();
        $items = array_values(filament()->getPanel('admin')->getNavigationItems());
        $this->assertCount(1, $items);
        $this->assertSame(5, $items[0]->getSort());
        $this->assertSame('heroicon-o-eye', $items[0]->getIcon());
    }

    #[DefineEnvironment('hideTheNavigationItem')]
    public function testTheNavigationItemMayBeHidden(): void
    {
        $this->login();

        $this->assertNotContains('Audit log', $this->items($this->document($this->get('/admin')->assertOk())));
        $this->get('/admin/audit')->assertOk();
    }

    #[DefineEnvironment('turnTheViewerOff')]
    public function testAPanelWithoutTheViewer(): void
    {
        $this->login();

        $document = $this->document($this->get('/admin')->assertOk());

        $this->assertFalse(Route::has('auditor.index'));
        $this->assertNotContains('Audit log', $this->items($document));
        $this->assertSame([], filament()->getPanel('admin')->getNavigationItems(), 'Another panel may show the viewer.');
        $this->one($document, 'head link[href$="vendor/auditor/app.css"]');
    }

    #[DefineEnvironment('configureTheViewer')]
    public function testTheOtherOptionsOfTheViewerAreTheOnesOfTheApplication(): void
    {
        $viewer = config('auditor.viewer');

        $this->assertIsArray($viewer);
        $this->assertTrue($viewer['enabled']);
        $this->assertSame('admin/audit', $viewer['prefix']);
        $this->assertSame(7, $viewer['page_size']);
        $this->assertFalse($viewer['activity_graph']);
    }

    public function testTheAssetsAreInTheHeadOfThePagesOfThePanel(): void
    {
        $this->login();
        $post = $this->createPost();

        foreach (['/admin/audit', '/admin/posts', '/admin/posts/'.$post->id] as $uri) {
            $document = $this->document($this->get($uri)->assertOk());

            $this->one($document, 'head link[href$="vendor/auditor/app.css"]');
            $script = $this->one($document, 'head script[src$="vendor/auditor/viewer.js"]');
            $this->assertSame('host', $script->getAttribute('data-dh-auditor-theme'), 'The color scheme is the one of Filament.');
            $this->assertTrue($script->hasAttribute('data-navigate-once'), 'Its listeners are added once in SPA mode.');
        }
    }

    public function testTheAssetsCarryTheNonceOfTheContentSecurityPolicy(): void
    {
        $this->assertStringNotContainsString('nonce', view('auditor-filament::assets')->render());

        Vite::useCspNonce('abc123');

        $assets = $this->document(view('auditor-filament::assets')->render());
        $this->assertSame('abc123', $this->one($assets, 'style')->getAttribute('nonce'));
        $this->assertSame('abc123', $this->one($assets, 'script')->getAttribute('nonce'));
    }

    protected function customizeTheNavigation(Application $app): void
    {
        AdminPanelProvider::$plugin = static fn (AuditorPlugin $plugin): AuditorPlugin => $plugin
            ->path('/history/of-changes/')
            ->navigationLabel(static fn (): string => 'Changes')
            ->navigationGroup('Administration')
            ->navigationIcon('heroicon-o-eye')
            ->navigationSort(5)
        ;
    }

    protected function hideTheNavigationItem(Application $app): void
    {
        AdminPanelProvider::$plugin = static fn (AuditorPlugin $plugin): AuditorPlugin => $plugin->navigation(static fn (): bool => false);
    }

    protected function turnTheViewerOff(Application $app): void
    {
        AdminPanelProvider::$plugin = static fn (AuditorPlugin $plugin): AuditorPlugin => $plugin->viewer(false);
    }

    protected function enableTheViewer(Application $app): void
    {
        $app['config']->set('auditor.viewer', ['enabled' => true]);
    }

    protected function configureTheViewer(Application $app): void
    {
        $app['config']->set('auditor.viewer', ['enabled' => false, 'prefix' => 'elsewhere', 'page_size' => 7, 'activity_graph' => false]);
    }

    /**
     * @return list<string> labels of the navigation items
     */
    private function items(HTMLDocument $document, string $selector = '.fi-sidebar-item'): array
    {
        $labels = [];
        foreach ($document->querySelectorAll($selector.' .fi-sidebar-item-label') as $label) {
            $labels[] = mb_trim((string) $label->textContent);
        }

        return $labels;
    }

    /**
     * @return list<string>
     */
    private function activeItems(HTMLDocument $document): array
    {
        return $this->items($document, '.fi-sidebar-item.fi-active');
    }
}
