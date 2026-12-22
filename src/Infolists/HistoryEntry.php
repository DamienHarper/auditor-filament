<?php

declare(strict_types=1);

namespace DH\AuditorFilament\Infolists;

use DH\AuditorFilament\Support\HasHistoryOptions;
use DH\AuditorFilament\Support\ReadableHistory;
use DH\AuditorFilament\Tests\Infolists\HistoryEntryTest;
use Filament\Infolists\Components\Entry;

/**
 * The history of the record in its infolist (or the form of its page), one page of actions at a time:
 *
 *     HistoryEntry::make()->limit(10)
 *
 * @see HistoryEntryTest
 */
final class HistoryEntry extends Entry
{
    use HasHistoryOptions;

    protected string $view = 'auditor-filament::history-entry';

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        // the history has its own title
        $this->hiddenLabel();
        $this->columnSpanFull();
    }

    /**
     * Whatever visible() and hidden() say, there is nothing to show without a history.
     */
    #[\Override]
    public function isHidden(): bool
    {
        return !ReadableHistory::exists($this->getRecord()) || parent::isHidden();
    }

    #[\Override]
    public static function getDefaultName(): string
    {
        return 'auditorHistory';
    }
}
