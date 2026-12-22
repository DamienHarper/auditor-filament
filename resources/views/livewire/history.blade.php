{{-- The "older" link of <x-auditor::history> is followed in place: a click with a modifier key opens it, except in
     a modal, which the new tab would not open. --}}
<div
    x-data
    x-on:click="
        const older = $event.target.closest('a[data-dh-auditor-older]')
        if (older && ({{ $isInModal ? 'true' : 'false' }} || ! ($event.metaKey || $event.ctrlKey || $event.shiftKey))) {
            $event.preventDefault()
            $wire.older(new URL(older.href).searchParams.get('{{ $this->cursorParameter() }}'))
        }
    "
    wire:loading.class="dh-auditor-loading"
>
    <x-auditor::history :model="$record" :limit="$limit" :attached="$attached" :details="$details" :after="$after" :cursor-parameter="$this->cursorParameter()" />
    @if (null !== $after)
        <div class="dh-auditor-newer">
            <x-filament::button color="gray" size="sm" wire:click="newer" data-auditor-newer>
                {{ $newer }}
            </x-filament::button>
        </div>
    @endif
</div>
