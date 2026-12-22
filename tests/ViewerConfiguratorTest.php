<?php

declare(strict_types=1);

namespace DH\AuditorFilament\Tests;

use DH\AuditorFilament\AuditorPlugin;
use DH\AuditorFilament\Tests\Fixtures\Post;
use DH\AuditorFilament\ViewerConfigurator;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\Http\Middleware\EnsureMultiFactorAuthenticationIsEnabled;
use Filament\Panel;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * The "auditor.viewer" options of a viewer shown in a panel.
 *
 * @internal
 */
#[Small]
#[CoversClass(ViewerConfigurator::class)]
final class ViewerConfiguratorTest extends TestCase
{
    public function testTheOptionsAreLeftAloneWithoutPanelThatShowsTheViewer(): void
    {
        $panels = [
            Panel::make()->id('plain'),
            Panel::make()->id('entries')->plugin(AuditorPlugin::make()->viewer(false)),
        ];

        $this->assertNull(ViewerConfigurator::configure($panels, null));
        $this->assertTrue(ViewerConfigurator::configure($panels, true));
        $this->assertSame(['prefix' => 'audit'], ViewerConfigurator::configure($panels, ['prefix' => 'audit']));
    }

    #[TestWith(['admin', 'audit', 'admin/audit'])]
    #[TestWith(['', 'audit', 'audit'])]
    #[TestWith(['back/office', '/logs/', 'back/office/logs'])]
    public function testTheViewerIsUnderThePathOfThePanel(string $panel, string $path, string $prefix): void
    {
        $options = ViewerConfigurator::configure([
            Panel::make()->id('other'),
            Panel::make()->id('main')->path($panel)->middleware(['web'])->authMiddleware(['auth'])->plugin(AuditorPlugin::make()->path($path)),
        ], true);

        $this->assertSame(['enabled' => true, 'prefix' => $prefix, 'domain' => null, 'middleware' => ['panel:main', 'web', 'auth'], 'layout' => 'auditor-filament::layout'], $options);
        $this->assertSame($options, ViewerConfigurator::configure([
            Panel::make()->id('main')->path($panel)->middleware(['web'])->authMiddleware(['auth'])->plugin(AuditorPlugin::make()->path($path)),
        ], $options), 'Options cached by "php artisan config:cache" give the same ones.');
    }

    public function testTheViewerIsOnTheDomainOfThePanel(): void
    {
        foreach (['admin.example.com', 'https://admin.example.com'] as $domain) {
            $options = ViewerConfigurator::configure([Panel::make()->id('admin')->domain($domain)->authMiddleware(['auth'])->plugin(AuditorPlugin::make())], []);

            $this->assertIsArray($options);
            $this->assertSame('admin.example.com', $options['domain']);
        }
    }

    public function testAPanelWhoseDomainHasAParameterCannotShowTheViewer(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('the panel "admin", whose domain "{account}.example.com" has a parameter, cannot show it');

        ViewerConfigurator::configure([Panel::make()->id('admin')->domain('{account}.example.com')->authMiddleware(['auth'])->plugin(AuditorPlugin::make())], []);
    }

    #[TestWith(['{locale}/admin', 'audit'])]
    #[TestWith(['admin', '{locale}/audit'])]
    public function testAPanelWhosePathHasAParameterCannotShowTheViewer(string $panel, string $path): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('the panel "admin", whose path has a parameter, cannot show it');

        ViewerConfigurator::configure([Panel::make()->id('admin')->path($panel)->authMiddleware(['auth'])->plugin(AuditorPlugin::make()->path($path))], []);
    }

    public function testAPanelWithSeveralDomainsCannotShowTheViewer(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('the panel "admin", which has several domains, cannot show it');

        ViewerConfigurator::configure([Panel::make()->id('admin')->domains(['a.example.com', 'b.example.com'])->authMiddleware(['auth'])->plugin(AuditorPlugin::make())], []);
    }

    /**
     * Filament checks them on each page of a panel, not in the middleware of the panel.
     */
    public function testTheViewerAsksForWhatThePagesOfThePanelRequire(): void
    {
        $options = ViewerConfigurator::configure([
            Panel::make()->id('admin')
                ->authMiddleware(['auth'])
                ->emailVerification(isRequired: true)
                ->multiFactorAuthentication([AppAuthentication::make()], isRequired: true)
                ->plugin(AuditorPlugin::make()),
        ], []);

        $this->assertIsArray($options);
        $this->assertSame(['panel:admin', 'auth', 'verified:filament.admin.auth.email-verification.prompt', EnsureMultiFactorAuthenticationIsEnabled::class], $options['middleware']);
    }

    /**
     * The restrictions of the application still apply, once, also to options cached by "php artisan config:cache".
     */
    public function testTheMiddlewareOfTheApplicationAreKept(): void
    {
        $panels = [Panel::make()->id('admin')->middleware(['web'])->authMiddleware(['auth:admin'])->plugin(AuditorPlugin::make())];

        $options = ViewerConfigurator::configure($panels, ['middleware' => ['web', 'auth', 'can:view-audit-log']]);

        $this->assertIsArray($options);
        $this->assertSame(['panel:admin', 'web', 'auth:admin', 'can:view-audit-log'], $options['middleware']);
        $this->assertSame($options, ViewerConfigurator::configure($panels, $options));
    }

    public function testAPanelWithoutAuthenticationCannotShowTheViewer(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('The panel "admin" has no authentication middleware');

        ViewerConfigurator::configure([Panel::make()->id('admin')->middleware(['web'])->plugin(AuditorPlugin::make())], []);
    }

    public function testTheViewerCannotBeAtTheRootOfThePanel(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('The path of the audit log viewer in the panel "admin" is empty');

        ViewerConfigurator::configure([Panel::make()->id('admin')->path('admin')->authMiddleware(['auth'])->plugin(AuditorPlugin::make()->path('/'))], []);
    }

    public function testTwoPanelsCannotShowTheViewer(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('the panels "admin" and "support" cannot both show it');

        ViewerConfigurator::configure([
            Panel::make()->id('admin')->authMiddleware(['auth'])->plugin(AuditorPlugin::make()),
            Panel::make()->id('support')->authMiddleware(['auth'])->plugin(AuditorPlugin::make()),
        ], []);
    }

    public function testAPanelWithTenantsCannotShowTheViewer(): void
    {
        $panel = Panel::make()->id('admin')->tenant(Post::class)->plugin(AuditorPlugin::make()->viewer(false));
        $this->assertSame([], ViewerConfigurator::configure([$panel], []));

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('The panel "admin" has tenants');

        ViewerConfigurator::configure([Panel::make()->id('admin')->tenant(Post::class)->plugin(AuditorPlugin::make())], []);
    }
}
