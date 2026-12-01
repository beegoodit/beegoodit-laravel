<x-filament-widgets::widget class="min-w-0">
    @include('filament-timeline::partials.styles')
    <x-filament::section class="min-w-0 overflow-hidden">
        <x-slot name="heading">
            {{ __('filament-timeline::messages.History') }}
        </x-slot>
        @if ($showsOrderToggle)
            <x-slot name="afterHeader">
                @include('filament-timeline::partials.order-toggle')
            </x-slot>
        @endif
        <x-slot name="headerEnd">
            <button 
                wire:click="refresh"
                wire:loading.attr="disabled"
                wire:target="refresh"
                class="p-1.5 rounded-lg text-gray-400 hover:text-gray-900 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-800 transition-all duration-200 disabled:opacity-50"
                title="{{ __('filament-timeline::messages.Refresh history') }}"
            >
                <div wire:loading.class="animate-spin" wire:target="refresh">
                    <x-heroicon-m-arrow-path class="w-5 h-5" />
                </div>
            </button>
        </x-slot>

        <div class="relative group/container min-w-0 overflow-hidden">
            @if ($direction === 'horizontal')
                @include('filament-timeline::partials.horizontal')
            @else
                @include('filament-timeline::partials.vertical')
            @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
