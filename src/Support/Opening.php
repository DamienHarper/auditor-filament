<?php

declare(strict_types=1);

namespace DH\AuditorFilament\Support;

use DH\AuditorFilament\Tests\Actions\HistoryActionTest;
use Filament\Actions\Contracts\HasActions;
use Illuminate\Support\Str;

/**
 * Tells one opening of a modal from another. Livewire remembers the history of a modal closed over another one: with the
 * same key, the next opening would be taken for the one that left the page, and stay empty.
 *
 * @see HistoryActionTest
 */
final readonly class Opening
{
    private const string ARGUMENT = 'auditorHistoryOpening';

    /**
     * @param mixed    $livewire the page of the modal
     * @param null|int $index    of the action among the mounted ones, null outside of a modal
     *
     * @return string kept with the mounted action, as long as the modal is open
     */
    public static function of(mixed $livewire, ?int $index): string
    {
        if (null === $index || !$livewire instanceof HasActions) {
            return '';
        }

        $path = 'mountedActions.'.$index.'.arguments.'.self::ARGUMENT;
        $opening = data_get($livewire, $path);
        if (!\is_string($opening)) {
            $opening = Str::random(8);
            data_set($livewire, $path, $opening);
        }

        return $opening;
    }

    /**
     * Index of the action whose modal has the schema component $key ("mountedActionSchema1.auditorHistory").
     */
    public static function indexOf(?string $key): ?int
    {
        return 1 === preg_match('/^mountedActionSchema(\d+)\b/', (string) $key, $matches) ? (int) $matches[1] : null;
    }
}
