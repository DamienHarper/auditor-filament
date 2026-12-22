<?php

declare(strict_types=1);

namespace DH\AuditorFilament\Tests\Actions;

use DH\AuditorFilament\Actions\HistoryAction;
use DH\AuditorFilament\Tests\Fixtures\Pages\ListPosts;
use DH\AuditorFilament\Tests\Fixtures\Pages\ViewPost;
use DH\AuditorFilament\Tests\Fixtures\Post;
use DH\AuditorFilament\Tests\TestCase;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * The history of a record in a slide-over.
 *
 * @internal
 */
#[Small]
#[CoversClass(HistoryAction::class)]
final class HistoryActionTest extends TestCase
{
    public function testTheHistoryOpensFromTheRowOfATable(): void
    {
        $this->login();
        $post = $this->createPost();
        Post::create(['title' => 'Another post']);

        $html = Livewire::test(ListPosts::class)
            ->mountAction(TestAction::make('auditorHistory')->table($post))
            ->assertMountedActionModalSee('History of Third title')
            ->getMountedActionModalHtml()
        ;

        $document = $this->document($html);
        $history = $this->one($document, '[data-dh-auditor-history]');
        $this->assertSame(Post::class.':'.$post->id, $history->getAttribute('data-dh-auditor-history'));
        $this->assertCount(2, $history->querySelectorAll('[data-dh-auditor-action]'), 'The limit of the action.');
        $this->assertNotCount(0, $document->querySelectorAll('.fi-modal-slide-over'));
        $this->assertCount(0, $document->querySelectorAll('.fi-modal-footer button[type="submit"]'), 'Nothing to submit.');
    }

    public function testTheHistoryOpensFromTheHeaderOfAPage(): void
    {
        $this->login();
        $post = $this->createPost();

        $html = Livewire::test(ViewPost::class, ['record' => $post->id])->mountAction('auditorHistory')->getMountedActionModalHtml();

        $history = $this->one($this->document($html), '[data-dh-auditor-history]');
        $this->assertCount(3, $history->querySelectorAll('[data-dh-auditor-action]'), 'The page size of the viewer.');
    }

    #[TestWith(['auditorHistory'])]
    #[TestWith(['infolist'])]
    public function testTheHistoryOpensAgainFromAnotherModal(string $action): void
    {
        $this->login();
        $page = Livewire::test(ViewPost::class, ['record' => $this->createPost()->id])->mountAction('more');

        for ($opening = 1; $opening <= 2; ++$opening) {
            $page->call('mountAction', $action);
            $this->one($this->document($page->getMountedActionModalHtml()), '[data-dh-auditor-history]');
            $this->assertStringContainsString('(true ||', (string) $page->getMountedActionModalHtml(), 'The links are always followed in place.');
            $page->call('$refresh');
            $this->assertCount(0, $this->document($page->getMountedActionModalHtml())->querySelectorAll('[data-dh-auditor-history]'), 'Kept as it is by Livewire.');
            $page->call('unmountAction', false);
        }
    }

    #[DefineEnvironment('restrictThePosts')]
    public function testTheActionIsHiddenFromAUserWhoMayNotReadTheHistory(): void
    {
        $this->login();
        $post = $this->createPost();

        Livewire::test(ListPosts::class)->assertActionHidden(TestAction::make('auditorHistory')->table($post));

        Gate::define('auditor', static fn (): bool => true);
        Livewire::test(ListPosts::class)->assertActionVisible(TestAction::make('auditorHistory')->table($post));
    }

    public function testAConditionOfTheApplicationAddsToTheRule(): void
    {
        $post = $this->createPost();

        foreach ([true, false] as $isVisible) {
            $action = HistoryAction::make()->record($post)->visible($isVisible);
            $this->assertSame(!$isVisible, $action->isHidden());
            $this->assertSame(!$isVisible, $action->isHiddenInGroup());
        }

        $this->assertTrue(HistoryAction::make()->visible(true)->isHidden(), 'The page that creates a record.');
        $this->assertTrue(HistoryAction::make()->visible(true)->isHiddenInGroup());
    }

    protected function restrictThePosts(Application $app): void
    {
        $app['config']->set('test.entities', [Post::class => ['roles' => ['view' => ['auditor']]]]);
    }
}
