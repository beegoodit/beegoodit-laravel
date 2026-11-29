<div
    role="group"
    aria-label="{{ __('filament-timeline::messages.Order') }}"
    class="inline-flex gap-0.5 rounded-lg bg-gray-100 p-0.5 dark:bg-gray-800"
>
    @foreach (['desc' => __('filament-timeline::messages.Newest first'), 'asc' => __('filament-timeline::messages.Oldest first')] as $value => $label)
        <button
            type="button"
            wire:key="timeline-order-{{ $value }}"
            wire:click="setOrder('{{ $value }}')"
            aria-pressed="{{ $order === $value ? 'true' : 'false' }}"
            @class([
                'rounded-md px-3 py-1.5 text-xs transition-colors',
                'bg-white font-semibold text-gray-950 shadow-sm dark:bg-gray-700 dark:text-white' => $order === $value,
                'font-medium text-gray-600 hover:text-gray-950 dark:text-gray-400 dark:hover:text-white' => $order !== $value,
            ])
        >
            {{ $label }}
        </button>
    @endforeach
</div>
