<?php

declare(strict_types=1);

namespace DH\AuditorFilament\Tests;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase as BaseTestCase;

/**
 * Every locale has the texts of the English one.
 *
 * @internal
 */
#[Small]
#[CoversNothing]
final class LanguageFilesTest extends BaseTestCase
{
    public function testEveryLocaleHasEveryText(): void
    {
        $expected = require __DIR__.'/../lang/en/auditor-filament.php';
        $files = glob(__DIR__.'/../lang/*/auditor-filament.php') ?: [];
        $this->assertCount(9, $files, 'The locales of auditor-laravel.');

        foreach ($files as $file) {
            $texts = require $file;
            $this->assertIsArray($texts);
            $this->assertSame(array_keys($expected), array_keys($texts), $file);
            $this->assertStringContainsString(':label', (string) $texts['history_of'], $file);
        }
    }
}
