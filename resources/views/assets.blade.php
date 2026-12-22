{{-- In the head of every page of a panel that has the plugin: the viewer and the histories. The files are the ones of
     auditor-laravel, published by "php artisan vendor:publish --tag=auditor-assets". The script leaves the color scheme
     to Filament and runs once, also when the panel navigates without reloading its pages (SPA mode). The tokens have no
     specificity, so that the theme of the panel may set them, though it is loaded before. --}}
@php $nonce = \Illuminate\Support\Facades\Vite::cspNonce(); @endphp
<link rel="stylesheet" href="{{ asset('vendor/auditor/app.css') }}">
<style @if (filled($nonce)) nonce="{{ $nonce }}" @endif>
    :where(:root) { --dh-background: var(--gray-50); --dh-card: #fff; }
    :where(.dark) { --dh-background: var(--gray-950); --dh-card: var(--gray-900); }
    /* on the body, where Filament declares the height of the topbar */
    :where(.fi-body) { --dh-header-height: 0px; }
    :where(.fi-body-has-topbar) { --dh-header-height: var(--topbar-height); }
    .dh-auditor-loading { opacity: .7; }
    .dh-auditor-newer { margin-top: .5rem; }
    /* the sub-header of a page sticks below the topbar (z-index 30), under its menus */
    [data-dh-auditor-viewer] .dh\:sm\:z-40 { z-index: 20; }
</style>
<script src="{{ asset('vendor/auditor/viewer.js') }}" data-dh-auditor-theme="host" data-navigate-once defer @if (filled($nonce)) nonce="{{ $nonce }}" @endif></script>
