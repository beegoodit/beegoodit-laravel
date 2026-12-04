<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <div>
            <x-filament::button type="submit">
                {{ __('filament-i18n::messages.save') }}
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
