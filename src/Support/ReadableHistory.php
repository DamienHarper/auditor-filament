<?php

declare(strict_types=1);

namespace DH\AuditorFilament\Support;

use DH\Auditor\Provider\Eloquent\EloquentProvider;
use DH\Auditor\Provider\Eloquent\Persistence\Reader\Reader;
use DH\AuditorLaravel\Viewer\ViewableEntity;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Model;

/**
 * Whether a record has a history the current user may read (a saved record of an audited model, whose "view" roles let
 * them in), and the key of its Livewire component.
 */
final readonly class ReadableHistory
{
    public static function exists(mixed $record): bool
    {
        if (!$record instanceof Model || !$record->exists || null === self::id($record)) {
            return false;
        }

        $container = Container::getInstance();

        return $container->make(EloquentProvider::class)->hasAuditTable($record::class)
            && $container->make(ViewableEntity::class)->isViewable($record);
    }

    /**
     * The key of a record as the audit log knows it: null for one it cannot turn into a string.
     */
    public static function id(Model $record): int|string|null
    {
        $key = $record->getKey();
        if ($key instanceof \Stringable) {
            $key = (string) $key;
        }

        return \is_int($key) || (\is_string($key) && '' !== $key) ? $key : null;
    }

    /**
     * Changes with the options and the last action of the history, so that it is read again once the page has saved the
     * record: Livewire keeps a component whose key stays the same as it is. $place tells apart the histories of one page.
     *
     * @param array{limit: null|int, attached: bool, details: bool|string} $options
     */
    public static function key(Model $record, string $place, array $options): string
    {
        $id = self::id($record);
        $last = null === $id ? null : Container::getInstance()->make(Reader::class)
            ->createRootQuery($record::class, $id, $options['attached'] ? [] : ['include' => [$record::class]])
            ->fetch(1, groupKey: false)
            ->firstCursor
        ;

        return 'auditor-history-'.hash('xxh128', serialize([$place, $record::class, $id, $options, $last]));
    }
}
