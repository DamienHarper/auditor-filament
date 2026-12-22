<?php

declare(strict_types=1);

namespace DH\AuditorFilament\Tests\Infolists;

use DH\AuditorFilament\Infolists\HistoryEntry;
use DH\AuditorFilament\Support\ReadableHistory;
use DH\AuditorFilament\Tests\Fixtures\Pages\ViewPost;
use DH\AuditorFilament\Tests\Fixtures\Post;
use DH\AuditorFilament\Tests\Fixtures\PostResource;
use DH\AuditorFilament\Tests\TestCase;
use Illuminate\Database\Eloquent\Casts\AsStringable;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Small;

/**
 * The history of a record in its infolist.
 *
 * @internal
 */
#[Small]
#[CoversClass(HistoryEntry::class)]
#[CoversClass(ReadableHistory::class)]
final class HistoryEntryTest extends TestCase
{
    public function testTheHistoryIsOnThePageOfTheRecord(): void
    {
        $this->login();
        $post = $this->createPost();

        $document = $this->document($this->get('/admin/posts/'.$post->id)->assertOk());

        $history = $this->one($document, '[data-dh-auditor-history]');
        $this->assertSame(Post::class.':'.$post->id, $history->getAttribute('data-dh-auditor-history'));
        $this->assertCount(2, $history->querySelectorAll('[data-dh-auditor-action]'), 'The limit of the entry.');
        $this->assertStringContainsString('(false ||', (string) $history->parentElement?->getAttribute('x-on:click'), 'The next page may be opened in a new tab.');
        $this->assertStringStartsWith('/admin/posts/'.$post->id.'?auditor_after_', (string) $this->one($document, 'a[data-dh-auditor-older]')->getAttribute('href'));
        $this->assertStringContainsString('/admin/audit/', (string) $history->querySelector('a[href*="/audit/"]')?->getAttribute('href'), 'The actions open in the viewer of the panel.');
    }

    #[DefineEnvironment('restrictThePosts')]
    public function testTheRolesOfTheModelApply(): void
    {
        $this->login();
        $post = $this->createPost();

        $this->assertCount(0, $this->document($this->get('/admin/posts/'.$post->id)->assertOk())->querySelectorAll('[data-dh-auditor-history]'));

        Gate::define('auditor', static fn (): bool => true);
        $this->one($this->document($this->get('/admin/posts/'.$post->id)->assertOk()), '[data-dh-auditor-history]');
    }

    public function testAConditionOfTheApplicationAddsToTheRule(): void
    {
        $post = $this->createPost();

        $this->assertFalse(HistoryEntry::make()->model($post)->visible(true)->isHidden());
        $this->assertTrue(HistoryEntry::make()->model($post)->visible(false)->isHidden());
        $this->assertTrue(HistoryEntry::make()->model(Post::class)->visible(true)->isHidden(), 'The page that creates a record.');
    }

    public function testTheHistoryIsReadAgainOnceTheRecordIsSaved(): void
    {
        $this->login();
        $post = $this->createPost();
        $page = Livewire::test(ViewPost::class, ['record' => $post->id]);

        $page->call('$refresh');
        $this->assertCount(0, $this->document($page->html())->querySelectorAll('[data-dh-auditor-history]'), 'Kept as it is by Livewire.');

        $post->update(['title' => 'Fourth title']);
        $page->call('$refresh');
        $this->assertStringContainsString('Fourth title', (string) $this->one($this->document($page->html()), '[data-dh-auditor-history]')->textContent);
    }

    public function testSeveralHistoriesOnOnePage(): void
    {
        $this->login();
        $post = $this->createPost();
        PostResource::$entries = static fn (): array => [HistoryEntry::make()];
        $page = Livewire::test(ViewPost::class, ['record' => $post->id]);
        PostResource::$entries = static fn (): array => [HistoryEntry::make(), HistoryEntry::make('own')];
        $page->call('$refresh');

        $this->assertCount(1, $this->document($page->html())->querySelectorAll('[data-dh-auditor-history]'), 'The one that was not there yet, not taken for the first.');
    }

    public function testTheKeyOfAHistoryChangesWithItsLastAction(): void
    {
        $options = ['limit' => null, 'attached' => true, 'details' => false];
        $post = $this->createPost();
        $key = ReadableHistory::key($post, 'modal', $options);

        $post->title = 'Typed in the form, not saved';
        $this->assertSame($key, ReadableHistory::key($post, 'modal', $options));
        $this->assertNotSame($key, ReadableHistory::key($post, 'entry', $options));
        $this->assertNotSame($key, ReadableHistory::key($post, 'modal', ['details' => true] + $options), 'An option may change on an open page.');
        $this->assertNotSame($key, ReadableHistory::key($this->createPost(), 'modal', $options));

        $post->save();
        $this->assertNotSame($key, ReadableHistory::key($post, 'modal', $options));

        $another = $this->createPost();
        DB::table('posts_audit')->delete();
        $this->assertNotSame(ReadableHistory::key($post, 'modal', $options), ReadableHistory::key($another, 'modal', $options), 'Two records without any action.');
    }

    public function testOnlyASavedRecordOfAnAuditedModelHasAHistory(): void
    {
        $user = $this->login();

        $this->assertTrue(ReadableHistory::exists($this->createPost()));
        $this->assertFalse(ReadableHistory::exists(new Post(['title' => 'Draft'])));
        $this->assertFalse(ReadableHistory::exists(new Post(['id' => 42])));
        $this->assertFalse(ReadableHistory::exists($user));
        $this->assertFalse(ReadableHistory::exists(null));
        $this->assertFalse(ReadableHistory::exists(['title' => 'An array record']));
    }

    public function testARecordWhoseKeyIsNotAStringHasNoHistory(): void
    {
        $post = $this->createPost();

        $this->assertSame($post->id, ReadableHistory::id($post));
        $this->assertSame('a', ReadableHistory::id(new Post()->mergeCasts(['id' => AsStringable::class])->forceFill(['id' => 'a'])));
        $this->assertNull(ReadableHistory::id(new Post()->mergeCasts(['id' => AsStringable::class])->forceFill(['id' => ''])));

        $post->mergeCasts(['id' => 'array'])->setRawAttributes(['id' => '[1]']);
        $this->assertNull(ReadableHistory::id($post));
        $this->assertFalse(ReadableHistory::exists($post));
    }

    #[DefineEnvironment('skipTheDisabledPosts')]
    public function testAModelWithoutAuditTableHasNoHistory(): void
    {
        $this->login();

        $this->assertFalse(ReadableHistory::exists(Post::create(['title' => 'Not audited'])));
    }

    public function testOptions(): void
    {
        $this->assertSame(['limit' => null, 'attached' => true, 'details' => false], HistoryEntry::make()->getHistoryOptions());
        $this->assertSame(
            ['limit' => 5, 'attached' => false, 'details' => 'admin'],
            HistoryEntry::make()->limit(static fn (): int => 5)->attached(static fn (): bool => false)->details(static fn (): string => 'admin')->getHistoryOptions(),
        );
        $this->assertTrue(HistoryEntry::make()->details()->getHistoryOptions()['details']);
        $this->assertSame(10, HistoryEntry::make()->limit(static fn (): string => '10')->getHistoryOptions()['limit']);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The limit of a history must be an integer or null; string given.');
        HistoryEntry::make()->limit(static fn (): string => 'ten')->getHistoryOptions();
    }

    protected function restrictThePosts(Application $app): void
    {
        $app['config']->set('test.entities', [Post::class => ['roles' => ['view' => ['auditor']]]]);
    }

    protected function skipTheDisabledPosts(Application $app): void
    {
        $app['config']->set('auditor.skip_disabled_entities', true);
        $app['config']->set('test.entities', [Post::class => ['enabled' => false]]);
    }
}
