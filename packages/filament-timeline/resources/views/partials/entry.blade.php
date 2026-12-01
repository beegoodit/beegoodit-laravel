<div class="flex gap-4 group">
    <div 
        class="relative z-10 flex h-8 w-8 items-center justify-center rounded-full bg-white dark:bg-gray-800 ring-4 ring-white dark:ring-gray-900 overflow-hidden shadow-sm border-2"
        style="border-color: {{ $entry->color ?? 'var(--color-gray-200)' }}"
    >
        @if ($entry->icon)
            <x-filament::icon 
                :icon="$entry->icon" 
                class="h-4 w-4"
                :style="$entry->color ? 'color: ' . $entry->color : ''"
            />
        @else
            <div class="h-2 w-2 rounded-full bg-gray-400"></div>
        @endif
    </div>

    {{-- Content --}}
    <div class="flex-1 pt-1">
        <div class="flex items-baseline justify-between gap-2">
            <h4 class="text-sm font-bold text-gray-900 dark:text-white leading-tight">
                @if ($entry->url)
                    <a href="{{ $entry->url }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition-colors">
                        {{ $entry->title }}
                    </a>
                @else
                    {{ $entry->title }}
                @endif
            </h4>
            @if($entry->occurredAt)
                <time class="text-xs text-gray-500 whitespace-nowrap" title="{{ $entry->hasTime ? $entry->occurredAt->toDateTimeString() : $entry->occurredAt->toDateString() }}">
                    {{ $showsClockTime ? ($entry->hasTime ? $entry->occurredAt->format('H:i') : '--:--') : $entry->occurredAt->diffForHumans() }}
                </time>
            @endif
        </div>

        @if ($entry->tags !== [])
            <div class="mt-1 flex flex-wrap gap-1.5">
                @foreach ($entry->tags as $tag)
                    <span
                        data-timeline-tag
                        @class([
                            'inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold',
                            'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' => $tag->color === null,
                        ])
                        @if ($tag->color !== null)
                            style="color: {{ $tag->color }}; background-color: color-mix(in srgb, {{ $tag->color }} 12%, transparent)"
                        @endif
                    >{{ $tag->label }}</span>
                @endforeach
            </div>
        @endif
        
        @if ($entry->description)
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400 leading-relaxed">
                {{ $entry->description }}
            </p>
        @endif
    </div>
</div>
