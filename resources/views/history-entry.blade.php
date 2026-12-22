@php
    $options = $getHistoryOptions();
    $place = 'entry:'.$getKey();
    $action = \DH\AuditorFilament\Support\Opening::indexOf($getKey());
    $opening = \DH\AuditorFilament\Support\Opening::of($getLivewire(), $action);
@endphp
<x-dynamic-component :component="$getEntryWrapperView()" :entry="$entry">
    @livewire(\DH\AuditorFilament\Livewire\History::NAME, ['record' => $getRecord(), 'place' => $place, 'isInModal' => null !== $action, ...$options], key(\DH\AuditorFilament\Support\ReadableHistory::key($getRecord(), $place.':'.$opening, $options)))
</x-dynamic-component>
