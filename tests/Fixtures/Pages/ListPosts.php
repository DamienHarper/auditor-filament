<?php

declare(strict_types=1);

namespace DH\AuditorFilament\Tests\Fixtures\Pages;

use DH\AuditorFilament\Tests\Fixtures\PostResource;
use Filament\Resources\Pages\ListRecords;

final class ListPosts extends ListRecords
{
    protected static string $resource = PostResource::class;
}
