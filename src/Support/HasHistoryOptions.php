<?php

declare(strict_types=1);

namespace DH\AuditorFilament\Support;

/**
 * The options of a history, shared by HistoryEntry and HistoryAction: the ones of the <x-auditor::history> component.
 */
trait HasHistoryOptions
{
    private \Closure|int|null $historyLimit = null;

    private bool|\Closure $hasAttachedModels = true;

    private bool|\Closure|string $historyDetails = false;

    /**
     * Actions per page (the page size of the viewer by default).
     */
    public function limit(\Closure|int|null $limit): static
    {
        $this->historyLimit = $limit;

        return $this;
    }

    /**
     * Whether the actions on the models attached to the record (audit roots) are included (they are by default).
     */
    public function attached(bool|\Closure $condition = true): static
    {
        $this->hasAttachedModels = $condition;

        return $this;
    }

    /**
     * Technical details of the actions: false (by default), true, or the gate ability that sees them.
     */
    public function details(bool|\Closure|string $details = true): static
    {
        $this->historyDetails = $details;

        return $this;
    }

    /**
     * Properties of the Livewire component that shows the history of the record.
     *
     * @return array{limit: null|int, attached: bool, details: bool|string}
     *
     * @throws \InvalidArgumentException when the limit is not a number
     */
    public function getHistoryOptions(): array
    {
        $limit = $this->evaluate($this->historyLimit);
        // a value of the environment is a string
        $limit = \is_string($limit) && ctype_digit($limit) ? (int) $limit : $limit;
        if (null !== $limit && !\is_int($limit)) {
            throw new \InvalidArgumentException(\sprintf('The limit of a history must be an integer or null; %s given.', get_debug_type($limit)));
        }

        $details = $this->evaluate($this->historyDetails);

        return [
            'limit' => $limit,
            'attached' => (bool) $this->evaluate($this->hasAttachedModels),
            'details' => \is_string($details) ? $details : (bool) $details,
        ];
    }
}
