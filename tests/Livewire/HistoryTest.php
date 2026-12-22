<?php

declare(strict_types=1);

namespace DH\AuditorFilament\Tests\Livewire;

use DH\AuditorFilament\Livewire\History;
use DH\AuditorFilament\Tests\Fixtures\Code;
use DH\AuditorFilament\Tests\Fixtures\Post;
use DH\AuditorFilament\Tests\TestCase;
use Illuminate\Foundation\Application;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Small;

/**
 * The history of a record, read page by page in place.
 *
 * @internal
 */
#[Small]
#[CoversClass(History::class)]
final class HistoryTest extends TestCase
{
    public function testThePagesAreReadInPlace(): void
    {
        $this->login();
        $component = Livewire::test(History::NAME, ['record' => $this->createPost(), 'limit' => 1]);

        $component->assertSee('Third title')->assertDontSee('created')->assertDontSeeHtml('data-auditor-newer');

        $component->call('older', $this->older($component));
        $component->assertDontSee('Third title')->assertSee('Second title')->assertSeeHtml('data-auditor-newer');

        $component->call('older', $this->older($component));
        $component->assertSee('created')->assertDontSee('Second title')->assertDontSeeHtml('data-dh-auditor-older>');

        $component->call('newer');
        $component->assertSee('Second title')->assertDontSee('Third title');

        $component->call('newer');
        $component->assertSee('Third title')->assertDontSeeHtml('data-auditor-newer');
    }

    public function testTheOlderLinkOpenedInANewTab(): void
    {
        $this->login();
        $post = $this->createPost();
        $component = Livewire::test(History::NAME, ['record' => $post, 'limit' => 1]);
        $cursor = $this->older($component);

        $parameter = $component->instance()->cursorParameter();
        $component = Livewire::withQueryParams([$parameter => $cursor])->test(History::NAME, ['record' => $post, 'limit' => 1]);
        $component->assertSee('Second title')->assertDontSee('Third title')->assertSeeHtml('data-auditor-newer');
        $component->call('newer');
        $component->assertSee('Third title')->assertDontSeeHtml('data-auditor-newer');

        foreach (['nonsense', ['x']] as $value) {
            Livewire::withQueryParams([$parameter => $value])->test(History::NAME, ['record' => $post, 'limit' => 1])->assertSet('cursors', []);
        }

        Livewire::withQueryParams([$parameter => $cursor])->test(History::NAME, ['record' => $this->createPost(), 'limit' => 1])->assertSet('cursors', []);
    }

    public function testADoubleClickOpensOnePage(): void
    {
        $this->login();
        $component = Livewire::test(History::NAME, ['record' => $this->createPost(), 'limit' => 1]);
        $cursor = $this->older($component);

        $component->call('older', $cursor)->call('older', $cursor)->assertSet('cursors', [$cursor])->assertSee('Second title');
    }

    public function testTheHistoriesOfOneRecordHaveTheirOwnCursor(): void
    {
        $this->login();
        $post = $this->createPost();
        $all = Livewire::test(History::NAME, ['record' => $post]);
        $own = Livewire::test(History::NAME, ['record' => $post, 'place' => 'own']);

        $this->assertNotSame($all->instance()->cursorParameter(), $own->instance()->cursorParameter());
    }

    public function testTheButtonTellsWhereItLeads(): void
    {
        $this->login();
        $component = Livewire::test(History::NAME, ['record' => $this->createPost(), 'limit' => 1]);

        $component->call('older', $this->older($component));
        $this->assertSame('Latest actions', mb_trim((string) $this->one($this->document($component->html()), '[data-auditor-newer]')->textContent));

        $component->call('older', $this->older($component));
        $this->assertSame('Newer', mb_trim((string) $this->one($this->document($component->html()), '[data-auditor-newer]')->textContent));
    }

    public function testTheHistoryOfARecordDeletedSinceIsStillRead(): void
    {
        $this->login();
        $post = $this->createPost();
        $component = Livewire::test(History::NAME, ['record' => $post, 'limit' => 1]);
        Post::query()->whereKey($post->id)->delete();

        $component->call('older', $this->older($component))->assertSee('Second title');
    }

    #[DefineEnvironment('auditTheCodes')]
    public function testTheKeyOfARecordMayHaveACast(): void
    {
        $this->login();
        $code = Code::create(['id' => 'abc', 'name' => 'First name']);
        $code->update(['name' => 'Second name']);
        $component = Livewire::test(History::NAME, ['record' => $code, 'limit' => 1]);

        $component->assertSee('Second name');
        $component->call('older', $this->older($component))->assertDontSee('Second name');
    }

    public function testAnInvalidCursorIsIgnored(): void
    {
        $this->login();

        Livewire::test(History::NAME, ['record' => $this->createPost(), 'limit' => 1])
            ->call('older', 'nonsense')
            ->assertSet('cursors', [])
            ->assertSee('Third title')
        ;
    }

    public function testTheOptionsAreTheOnesOfTheComponent(): void
    {
        $this->login();
        $post = $this->createPost();

        Livewire::test(History::NAME, ['record' => $post])->assertSee('Third title')->assertDontSeeHtml('data-dh-auditor-details');
        Livewire::test(History::NAME, ['record' => $post, 'details' => true])->assertSeeHtml('data-dh-auditor-details');
        Livewire::test(History::NAME, ['record' => $post, 'details' => 'unknown-ability'])->assertDontSeeHtml('data-dh-auditor-details');
    }

    public function testTheRecordCannotBeChangedByTheBrowser(): void
    {
        $this->login();
        $component = Livewire::test(History::NAME, ['record' => $this->createPost()]);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        $component->set('details', true);
    }

    protected function auditTheCodes(Application $app): void
    {
        $app['config']->set('test.entities', [Code::class => []]);
    }

    /**
     * @param Testable<History> $component
     */
    private function older(Testable $component): string
    {
        $href = (string) $this->one($this->document($component->html()), 'a[data-dh-auditor-older]')->getAttribute('href');
        parse_str((string) parse_url($href, PHP_URL_QUERY), $query);
        $cursor = $query[$component->instance()->cursorParameter()] ?? null;
        $this->assertIsString($cursor);

        return $cursor;
    }
}
