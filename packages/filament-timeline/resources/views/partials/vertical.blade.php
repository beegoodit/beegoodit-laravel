@if ($grouping === 'day')
    <div
        wire:loading.class="opacity-50 transition-opacity duration-500"
        wire:target="refresh, setOrder"
        class="space-y-6"
    >
        @forelse ($this->getDayGroups() as $dayKey => $group)
            <div wire:key="timeline-day-{{ $dayKey }}" data-timeline-day="{{ $dayKey }}">
                <h3 class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-400">
                    {{ $group['label'] }}
                </h3>

                <div class="relative">
                    <div class="absolute left-4 top-0 bottom-0 w-0.5 bg-gray-200 dark:bg-gray-700"></div>

                    <div class="relative space-y-4">
                        @foreach ($group['entries'] as $entry)
                            @include('filament-timeline::partials.entry', ['entry' => $entry, 'showsClockTime' => true])
                        @endforeach
                    </div>
                </div>
            </div>
        @empty
            <div class="py-4 text-center text-sm text-gray-500">
                {{ __('filament-timeline::messages.No history items found.') }}
            </div>
        @endforelse
    </div>
@else
    {{-- Vertical Line --}}
    <div class="absolute left-4 top-0 bottom-0 w-0.5 bg-gray-200 dark:bg-gray-700"></div>

    <div 
        wire:loading.class="opacity-50 transition-opacity duration-500"
        wire:target="refresh"
        class="space-y-8 relative"
    >
        @forelse ($entries as $entry)
            @include('filament-timeline::partials.entry', ['entry' => $entry, 'showsClockTime' => false])
        @empty
            <div class="py-4 text-center text-sm text-gray-500">
                {{ __('filament-timeline::messages.No history items found.') }}
            </div>
        @endforelse
    </div>
@endif
