<?php

declare(strict_types=1);

namespace DH\AuditorFilament\Support;

/**
 * The texts of the package.
 */
final readonly class Translation
{
    /**
     * @param array<string, null|string> $replace
     */
    public static function get(string $key, array $replace = []): string
    {
        $text = __('auditor-filament::auditor-filament.'.$key, $replace);

        return \is_string($text) ? $text : $key;
    }
}
