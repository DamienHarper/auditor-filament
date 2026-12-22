<?php

declare(strict_types=1);

namespace DH\AuditorFilament\Actions;

use DH\AuditorFilament\Support\HasHistoryOptions;
use DH\AuditorFilament\Support\Opening;
use DH\AuditorFilament\Support\ReadableHistory;
use DH\AuditorFilament\Support\Translation;
use DH\AuditorFilament\Tests\Actions\HistoryActionTest;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;

/**
 * Opens the history of a record in a slide-over, from the row of a table or the header of a page:
 *
 *     ->recordActions([HistoryAction::make()])
 *
 * @see HistoryActionTest
 */
final class HistoryAction extends Action
{
    use HasHistoryOptions;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->label(static fn (): string => Translation::get('history'));
        $this->icon(Heroicon::OutlinedClock);
        $this->defaultColor('gray');
        $this->slideOver();
        $this->modalHeading(static fn (HistoryAction $action): string => Translation::get('history_of', ['label' => $action->getRecordTitle()]));
        $this->modalSubmitAction(false);
        $this->modalCancelAction(static fn (Action $action): Action => $action->label(Translation::get('close')));
        $this->modalContent(static fn (HistoryAction $action, Model $record): View => view('auditor-filament::history-modal', ['record' => $record, 'options' => $action->getHistoryOptions(), 'opening' => Opening::of($action->getLivewire(), $action->getNestingIndex())]));
    }

    /**
     * Whatever visible() and hidden() say, there is nothing to open without a history (isHidden() asks this too).
     */
    #[\Override]
    public function isHiddenInGroup(): bool
    {
        return !ReadableHistory::exists($this->getRecord()) || parent::isHiddenInGroup();
    }

    #[\Override]
    public static function getDefaultName(): string
    {
        return 'auditorHistory';
    }
}
