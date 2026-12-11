@php
    /** @var \Filament\Pages\Page&\BeegoodIT\FilamentAi\Filament\Concerns\InteractsWithAiChanges $this */
    $recorded = $this->aiChangesRecorded();
    $groups = $recorded ? $this->aiChangeGroups() : [];
    $total = array_sum(array_column($groups, 'count'));
    $open = array_sum(array_column($groups, 'open'));
@endphp

{{-- What the AI changed in this conversation, by tool call, with Revert. Without
     owen-it/laravel-auditing nothing is recorded: the section says so. --}}
<section class="space-y-3">
    <div class="flex items-baseline justify-between gap-2">
        <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
            {{ __('filament-ai::ai.audit.heading') }}
            @if ($total > 0)
                <span class="font-normal normal-case tracking-normal">({{ $total }})</span>
            @endif
        </h3>

        @if ($open > 0)
            {{ $this->revertAiChangesAction }}
        @endif
    </div>

    @if (! $recorded)
        <p class="text-sm text-gray-500 dark:text-gray-400">
            {{ __('filament-ai::ai.audit.not_recorded') }}
        </p>
    @elseif ($groups === [])
        <p class="text-sm text-gray-500 dark:text-gray-400">
            {{ __('filament-ai::ai.audit.empty') }}
        </p>
    @else
        <ul class="space-y-4 text-sm">
            @foreach ($groups as $group)
                <li class="space-y-1" wire:key="ai-change-group-{{ $group['tool_call_id'] }}">
                    <div class="flex items-baseline justify-between gap-2">
                        <span class="font-medium text-gray-950 dark:text-gray-100">
                            {{ $group['tool'] !== '' ? $group['tool'] : __('filament-ai::ai.audit.unknown_tool') }}
                        </span>

                        @if ($group['open'] > 0)
                            {{ ($this->revertAiChangesAction)(['toolCall' => $group['tool_call_id']]) }}
                        @else
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                {{ __('filament-ai::ai.audit.reverted_label') }}
                            </span>
                        @endif
                    </div>

                    <p
                        class="text-xs text-gray-500 dark:text-gray-400"
                        @if ($group['at']) title="{{ $group['at']->toDateTimeString() }}" @endif
                    >
                        {{ trans_choice('filament-ai::ai.audit.records', $group['count'], ['count' => $group['count']]) }}
                        @if ($group['at'])
                            · {{ $group['at']->diffForHumans() }}
                        @endif
                    </p>

                    <ul class="space-y-0.5">
                        @foreach ($group['records'] as $record)
                            <li @class(['flex gap-1 break-all', 'text-gray-400 line-through dark:text-gray-500' => $record['reverted']])>
                                <span class="shrink-0 text-gray-500 dark:text-gray-400">
                                    {{ __('filament-ai::ai.audit.events.'.$record['event']) }}:
                                </span>
                                @if ($record['url'] !== null)
                                    <x-filament::link :href="$record['url']" size="sm">{{ $record['label'] }}</x-filament::link>
                                @else
                                    <span class="text-gray-950 dark:text-gray-100">{{ $record['label'] }}</span>
                                @endif
                            </li>
                        @endforeach

                        @if ($group['count'] > count($group['records']))
                            <li class="text-xs text-gray-500 dark:text-gray-400">
                                {{ trans_choice('filament-ai::ai.audit.more', $group['count'] - count($group['records']), ['count' => $group['count'] - count($group['records'])]) }}
                            </li>
                        @endif
                    </ul>
                </li>
            @endforeach
        </ul>
    @endif
</section>
