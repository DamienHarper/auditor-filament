<?php

declare(strict_types=1);

namespace DH\AuditorFilament\Livewire;

use DH\Auditor\Provider\Eloquent\Persistence\Reader\RootQuery;
use DH\AuditorFilament\Support\ReadableHistory;
use DH\AuditorFilament\Support\Translation;
use DH\AuditorFilament\Tests\Livewire\HistoryTest;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The history of a record, <x-auditor::history>, whose pages are read in place.
 *
 * @see HistoryTest
 */
final class History extends Component
{
    public const string NAME = 'auditor-filament.history';

    /**
     * The record itself is not kept: its history remains once it is deleted.
     *
     * @var class-string<Model>
     */
    #[Locked]
    public string $class;

    #[Locked]
    public int|string $key;

    /**
     * Tells apart the histories of one record on a page.
     */
    #[Locked]
    public string $place = '';

    #[Locked]
    public bool $isInModal = false;

    #[Locked]
    public ?int $limit = null;

    #[Locked]
    public bool $attached = true;

    #[Locked]
    public bool|string $details = false;

    /**
     * Cursors of the pages opened since the first one, the current page last.
     *
     * @var list<string>
     */
    #[Locked]
    public array $cursors = [];

    /**
     * The "older" link opened in a new tab holds the cursor of its page in the query string.
     */
    public function mount(Model $record): void
    {
        $this->class = $record::class;
        $this->key = ReadableHistory::id($record) ?? throw new \InvalidArgumentException(\sprintf('A "%s" without key, or whose key is not a string, has no history.', $record::class));

        $cursor = request()->query($this->cursorParameter());
        if (\is_string($cursor)) {
            $this->older($cursor);
        }
    }

    /**
     * Opens the page of the "older" link.
     */
    public function older(string $cursor): void
    {
        // a double click asks for the same page twice
        if (RootQuery::isCursor($cursor) && !\in_array($cursor, $this->cursors, true)) {
            $this->cursors[] = $cursor;
        }
    }

    /**
     * Goes back to the page the current one was opened from.
     */
    public function newer(): void
    {
        array_pop($this->cursors);
    }

    /**
     * Its own for each history of a page.
     */
    public function cursorParameter(): string
    {
        return 'auditor_after_'.hash('crc32b', serialize([$this->class, $this->key, $this->place]));
    }

    public function render(): View
    {
        $record = new $this->class();
        // through the cast of the key, when it has one
        $record->forceFill([$record->getKeyName() => $this->key]);

        return view('auditor-filament::livewire.history', [
            'record' => $record,
            'after' => [] === $this->cursors ? null : $this->cursors[array_key_last($this->cursors)],
            // from the second page, or from any page opened in a new tab
            'newer' => Translation::get(1 === \count($this->cursors) ? 'latest' : 'newer'),
        ]);
    }
}
