<?php

declare(strict_types=1);

namespace DH\AuditorFilament\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use DH\AuditorFilament\AuditorFilamentServiceProvider;
use DH\AuditorFilament\Tests\Fixtures\AdminPanelProvider;
use DH\AuditorFilament\Tests\Fixtures\FirstServiceProvider;
use DH\AuditorFilament\Tests\Fixtures\Post;
use DH\AuditorFilament\Tests\Fixtures\PostResource;
use DH\AuditorFilament\Tests\Fixtures\User;
use DH\AuditorLaravel\AuditorServiceProvider;
use Dom\Element;
use Dom\HTMLDocument;
use Filament\Actions\ActionsServiceProvider;
use Filament\Facades\Filament;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\QueryBuilder\QueryBuilderServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as OrchestraTestCase;
use RyanChandler\BladeCaptureDirective\BladeCaptureDirectiveServiceProvider;
use Symfony\Component\HttpFoundation\Response;

abstract class TestCase extends OrchestraTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', static function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('posts', static function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->timestamps();
        });
        Schema::create('codes', static function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('name');
        });
        $this->artisan('audit:schema:update')->assertExitCode(0);
    }

    protected function tearDown(): void
    {
        AdminPanelProvider::$plugin = null;
        PostResource::$entries = null;
        parent::tearDown();
    }

    /**
     * In the order of a real application: the discovered packages by name (auditor-filament before auditor-laravel and
     * Filament), then the providers of the application.
     */
    protected function getPackageProviders(mixed $app): array
    {
        return [
            BladeHeroiconsServiceProvider::class,
            BladeIconsServiceProvider::class,
            AuditorFilamentServiceProvider::class,
            AuditorServiceProvider::class,
            ActionsServiceProvider::class,
            FirstServiceProvider::class,
            FilamentServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            NotificationsServiceProvider::class,
            QueryBuilderServiceProvider::class,
            SchemasServiceProvider::class,
            SupportServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            LivewireServiceProvider::class,
            BladeCaptureDirectiveServiceProvider::class,
            AdminPanelProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $app['config']->set('auditor.entities', $app['config']->get('test.entities') ?? [Post::class => []]);
        $app['config']->set('auditor.connection', 'testing');
        $app['config']->set('auditor.storage_connection', 'testing');
        $app['config']->set('auditor.discover', []);
    }

    /**
     * Signs a user in and makes the panel "admin" the current one, for the tests of Livewire components.
     */
    protected function login(): User
    {
        $user = User::create(['name' => 'Alice', 'password' => 'secret']);
        $this->actingAs($user);
        Filament::setCurrentPanel('admin');

        return $user;
    }

    /**
     * A post with three actions in its history.
     */
    protected function createPost(): Post
    {
        $post = Post::create(['title' => 'First title']);
        $post->update(['title' => 'Second title']);
        $post->update(['title' => 'Third title']);

        return $post;
    }

    /**
     * @param string|TestResponse<Response> $html
     */
    protected function document(string|TestResponse $html): HTMLDocument
    {
        return HTMLDocument::createFromString(\is_string($html) ? $html : (string) $html->getContent(), LIBXML_NOERROR);
    }

    protected function one(HTMLDocument $document, string $selector): Element
    {
        $elements = $document->querySelectorAll($selector);
        $this->assertCount(1, $elements, $selector);
        $element = $elements->item(0);
        $this->assertInstanceOf(Element::class, $element);

        return $element;
    }
}
