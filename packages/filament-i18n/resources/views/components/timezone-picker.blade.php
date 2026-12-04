<div
    x-load
    x-load-src="{{ \Filament\Support\Facades\FilamentAsset::getAlpineComponentSrc('timezone-picker', 'beegoodit/filament-i18n') }}"
    x-data="timezoneSelector(@js($getState() ?? ''), @js($getStatePath()))"
    class="w-full"
    wire:ignore.self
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
    
    /* Force timezone map container and all Leaflet elements to stay below Filament navbar */
    /* Filament navbar is typically z-30 or z-40, so we cap everything at z-20 */
    .timezone-map-container,
    [id^="timezone-map"] {
        position: relative !important;
        z-index: 1 !important;
        isolation: isolate !important;
    }
    
    /* Override all Leaflet z-index values - cap them at 20 to stay below navbar */
    .timezone-map-container .leaflet-container,
    .timezone-map-container .leaflet-pane,
    .timezone-map-container .leaflet-map-pane,
    .timezone-map-container .leaflet-tile-pane,
    .timezone-map-container .leaflet-overlay-pane,
    .timezone-map-container .leaflet-shadow-pane,
    .timezone-map-container .leaflet-marker-pane,
    .timezone-map-container .leaflet-tooltip-pane,
    .timezone-map-container .leaflet-popup-pane,
    .timezone-map-container .leaflet-control-container,
    .timezone-map-container .leaflet-control,
    .timezone-map-container .leaflet-popup,
    .timezone-map-container .leaflet-popup-content-wrapper,
    .timezone-map-container .leaflet-tooltip,
    .timezone-map-container .leaflet-zoom-box,
    .timezone-map-container .leaflet-image-layer,
    .timezone-map-container .leaflet-layer,
    .timezone-map-container .leaflet-tile-container,
    .timezone-map-container .leaflet-tile,
    .timezone-map-container .leaflet-objects-pane,
    .timezone-map-container .leaflet-shadow-pane img,
    .timezone-map-container .leaflet-marker-icon,
    .timezone-map-container .leaflet-marker-shadow,
    .timezone-map-container [class*="leaflet"],
    [id^="timezone-map"] .leaflet-container,
    [id^="timezone-map"] .leaflet-pane,
    [id^="timezone-map"] .leaflet-map-pane,
    [id^="timezone-map"] .leaflet-tile-pane,
    [id^="timezone-map"] .leaflet-overlay-pane,
    [id^="timezone-map"] .leaflet-shadow-pane,
    [id^="timezone-map"] .leaflet-marker-pane,
    [id^="timezone-map"] .leaflet-tooltip-pane,
    [id^="timezone-map"] .leaflet-popup-pane,
    [id^="timezone-map"] .leaflet-control-container,
    [id^="timezone-map"] .leaflet-control,
    [id^="timezone-map"] .leaflet-popup,
    [id^="timezone-map"] .leaflet-popup-content-wrapper,
    [id^="timezone-map"] .leaflet-tooltip,
    [id^="timezone-map"] .leaflet-zoom-box,
    [id^="timezone-map"] .leaflet-image-layer,
    [id^="timezone-map"] .leaflet-layer,
    [id^="timezone-map"] .leaflet-tile-container,
    [id^="timezone-map"] .leaflet-tile,
    [id^="timezone-map"] .leaflet-objects-pane,
    [id^="timezone-map"] .leaflet-shadow-pane img,
    [id^="timezone-map"] .leaflet-marker-icon,
    [id^="timezone-map"] .leaflet-marker-shadow,
    [id^="timezone-map"] [class*="leaflet"] {
        z-index: 20 !important;
    }
    </style>
    @endonce
    
    <div class="space-y-2">
        @if ($getLabel() && ! $isLabelHidden())
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                {{ $getLabel() }}
            </label>
        @endif

        <!-- Interactive Leaflet Map -->
        <div class="hidden md:block" wire:ignore>
            <div class="mb-4 rounded-lg bg-primary-50 dark:bg-primary-900/20 border border-primary-200 dark:border-primary-800 p-4">
                <div class="flex items-center gap-2 text-sm text-primary-700 dark:text-primary-400">
                    <svg class="w-4 h-4 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20" style="width: 1rem; height: 1rem;">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                    </svg>
                    <span>{{ __('filament-i18n::messages.click_timezone_region') }}</span>
                </div>
            </div>
            
            <div class="relative">
                <div id="timezone-map" class="timezone-map-container w-full rounded-t-lg" style="aspect-ratio: 16 / 9; min-height: 400px; background: #f0f0f0; border: 1px solid #ccc; border-bottom: none;">
                    <div class="flex items-center justify-center h-full text-gray-500">
                        <div class="text-center">
                            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-500 mx-auto mb-2"></div>
                            <div>{{ __('filament-i18n::messages.loading_map') }}</div>
                        </div>
                    </div>
                </div>
                
                <!-- Dark Footer Bar -->
                <div class="bg-gray-700 dark:bg-gray-800 text-white rounded-b-lg px-4 py-3 flex items-center justify-between">
                    <div class="flex items-center">
                        <span x-show="selectedTimezone" x-text="selectedTimezone" class="text-base font-medium"></span>
                        <span x-show="!selectedTimezone" class="text-base font-medium">{{ __('filament-i18n::messages.no_timezone_selected') }}</span>
                    </div>
                    <div 
                        x-show="selectedTimezone" 
                        x-cloak
                        class="flex items-center gap-2 text-sm"
                    >
                        <span x-text="currentTime" class="font-mono font-medium"></span>
                        <span>|</span>
                        <span x-text="utcOffset" class="font-medium"></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mobile fallback: Simple select -->
        <div class="md:hidden">
            <select 
                x-model="selectedTimezone"
                @change="selectTimezone($event.target.value)"
                class="w-full rounded-lg border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 px-3 py-2"
            >
                <option value="">{{ __('filament-i18n::messages.select_timezone') }}</option>
                <option value="UTC">UTC (Coordinated Universal Time)</option>
                <option value="Europe/Berlin">Europe/Berlin (Germany)</option>
                <option value="Europe/London">Europe/London (UK)</option>
                <option value="Europe/Paris">Europe/Paris (France)</option>
                <option value="Europe/Vienna">Europe/Vienna (Austria)</option>
                <option value="Europe/Zurich">Europe/Zurich (Switzerland)</option>
                <option value="America/New_York">America/New York (EST)</option>
                <option value="America/Los_Angeles">America/Los Angeles (PST)</option>
                <option value="Asia/Tokyo">Asia/Tokyo (Japan)</option>
                <option value="Australia/Sydney">Australia/Sydney</option>
            </select>
        </div>
    </div>
</div>
