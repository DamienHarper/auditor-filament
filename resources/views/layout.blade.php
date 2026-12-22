{{-- The pages of the viewer in the layout of the panel. --}}
<x-filament-panels::layout.index :livewire="new \DH\AuditorFilament\ViewerPage($__env->yieldContent('title'))">
    <div class="fi-page">
        <div class="fi-page-header-main-ctn">
            <div class="fi-page-content">
                @yield('dh_auditor_content')
            </div>
        </div>
    </div>
    @yield('javascripts')
</x-filament-panels::layout.index>
