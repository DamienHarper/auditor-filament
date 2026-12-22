<?php

declare(strict_types=1);

namespace DH\AuditorFilament;

use DH\AuditorFilament\Support\Translation;

/**
 * What the layout of a panel reads of the Livewire component of its page, for a page of the viewer, which has none: its
 * title, the label of the viewer for a page without one.
 */
final readonly class ViewerPage
{
    public function __construct(private string $title) {}

    public function getTitle(): string
    {
        // the layout escapes the title, already escaped by the section of the page
        $title = html_entity_decode($this->title, ENT_QUOTES | ENT_HTML5);

        // and drops its tags: the label of an object may look like one
        return '' === $title ? Translation::get('navigation') : str_replace('<', '‹', $title);
    }

    /**
     * @return list<string>
     */
    public function getRenderHookScopes(): array
    {
        return [self::class];
    }

    /**
     * @return array<string, string>
     */
    public function getExtraBodyAttributes(): array
    {
        return [];
    }
}
