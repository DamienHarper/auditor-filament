<?php

declare(strict_types=1);

namespace DH\AuditorFilament\Tests\Fixtures;

use DH\AuditorFilament\Actions\HistoryAction;
use DH\AuditorFilament\Infolists\HistoryEntry;
use DH\AuditorFilament\Tests\Fixtures\Pages\ListPosts;
use DH\AuditorFilament\Tests\Fixtures\Pages\ViewPost;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class PostResource extends Resource
{
    /**
     * @var null|\Closure(): list<Component> components of the infolist
     */
    public static ?\Closure $entries = null;

    protected static ?string $model = Post::class;

    protected static ?string $recordTitleAttribute = 'title';

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components(self::$entries instanceof \Closure ? (self::$entries)() : [TextEntry::make('title'), HistoryEntry::make()->limit(2)]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('title')])->recordActions([HistoryAction::make()->limit(2)]);
    }

    public static function getPages(): array
    {
        return ['index' => ListPosts::route('/'), 'view' => ViewPost::route('/{record}')];
    }
}
