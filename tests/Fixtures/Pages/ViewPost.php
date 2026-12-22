<?php

declare(strict_types=1);

namespace DH\AuditorFilament\Tests\Fixtures\Pages;

use DH\AuditorFilament\Actions\HistoryAction;
use DH\AuditorFilament\Infolists\HistoryEntry;
use DH\AuditorFilament\Tests\Fixtures\PostResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

final class ViewPost extends ViewRecord
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            HistoryAction::make(),
            Action::make('more')->requiresConfirmation()->extraModalFooterActions([
                HistoryAction::make(),
                Action::make('infolist')->schema([HistoryEntry::make()]),
            ]),
        ];
    }
}
