@php
    use Filament\Support\Facades\FilamentAsset;

    /**
     * @var string $statePath
     * @var string $regionsUrl
     * @var string $attribution
     * @var bool $twelveHourClock
     * @var list<string> $offered
     */
@endphp

{{-- The map below TimezonePicker's select: a second way to choose on larger screens, bound to the
     same state. The select is the accessible control; the map is hidden from screen readers. --}}
<div
    x-load
    x-load-src="{{ FilamentAsset::getAlpineComponentSrc('timezone-picker', 'beegoodit/filament-i18n') }}"
    x-load-css="[@js(FilamentAsset::getStyleHref('timezone-picker', 'beegoodit/filament-i18n'))]"
    x-data="timezoneSelector(@js($statePath), @js($regionsUrl), @js($attribution), @js($twelveHourClock), @js($offered))"
    class="mt-3 hidden w-full md:block"
    wire:ignore
    aria-hidden="true"
>
    @once
        <style>
            .timezone-tooltip {
                background-color: rgba(0, 0, 0, 0.8) !important;
                color: white !important;
                border: none !important;
                border-radius: 4px !important;
                padding: 4px 8px !important;
                font-size: 12px !important;
                font-weight: 500 !important;
            }

            .timezone-tooltip::before {
                border-top-color: rgba(0, 0, 0, 0.8) !important;
            }

            /* Leaflet's panes use z-indexes up to 1000; this keeps all of them below Filament's top bar. */
            .timezone-map-container {
                position: relative;
                z-index: 0;
                isolation: isolate;
            }

            .timezone-map-container .leaflet-control-attribution {
                font-size: 10px;
            }

            .dark .timezone-map-container .leaflet-control-attribution {
                background: rgba(15, 23, 42, 0.8);
                color: #94a3b8;
            }

            .dark .timezone-map-container .leaflet-control-attribution a {
                color: #93c5fd;
            }
        </style>
    @endonce

    <p class="mb-2 text-sm text-gray-500 dark:text-gray-400">
        {{ __('filament-i18n::messages.click_timezone_region') }}
    </p>

    <div x-ref="offsets" class="relative mb-0.5 h-[18px] overflow-hidden text-[10px] font-medium leading-[18px]"></div>

    <div class="relative">
        <div x-ref="map" class="timezone-map-container w-full overflow-hidden rounded-t-lg border border-b-0 border-gray-200 dark:border-white/10"></div>
        <p x-ref="mapError" class="hidden px-4 py-6 text-center text-sm text-gray-500">
            {{ __('filament-i18n::messages.map_unavailable') }}
        </p>

        <div class="flex items-center justify-between rounded-b-lg bg-gray-700 px-4 py-3 text-white dark:bg-gray-800">
            <span class="text-base font-medium" x-text="selectedTimezone || @js(__('filament-i18n::messages.no_timezone_selected'))"></span>
            <div x-show="selectedTimezone" x-cloak class="flex items-center gap-2 text-sm">
                <span x-text="currentTime" class="font-mono font-medium"></span>
                <span>|</span>
                <span x-text="utcOffset" class="font-medium"></span>
            </div>
        </div>
    </div>
</div>
