{{-- The "Language & region" card on filament-user-profile's dashboard, in the same look as its cards. --}}
<div class="flex">
    <x-filament::section class="flex-1 flex flex-col">
        <div class="flex flex-col h-full">
            <div class="flex items-center gap-4 grow min-h-[7rem] sm:min-h-[8rem]">
                <div class="p-3 bg-amber-100 rounded-lg dark:bg-amber-900/30 shrink-0">
                    <x-heroicon-o-language class="w-6 h-6 text-amber-600 dark:text-amber-400" />
                </div>
                <div>
                    <h2 class="text-lg font-bold">{{ __('filament-i18n::messages.language_and_region') }}</h2>
                    <p class="text-sm text-gray-400 dark:text-gray-500">
                        {{ __('filament-i18n::messages.language_and_region_subheading') }}
                    </p>
                </div>
            </div>
        </div>
        <x-slot name="footer">
            <div class="flex">
                <x-filament::button tag="a" :href="\BeegoodIT\FilamentI18n\Filament\Pages\LanguageAndRegion::getUrl()" color="gray"
                    outlined size="sm" class="w-full sm:w-auto">
                    {{ __('filament-i18n::messages.manage_language_and_region') }}
                </x-filament::button>
            </div>
        </x-slot>
    </x-filament::section>
</div>
