<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Theme Selection (Client-side, localStorage) --}}
        <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white mb-4">
                {{ __('filament-user-profile::messages.Theme') }}
            </h3>
            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                {{ __('filament-user-profile::messages.Choose your preferred color scheme. This setting is saved in your browser.') }}
            </p>
            @include('filament-user-profile::components.theme-toggle')
        </div>
    </div>
</x-filament-panels::page>
