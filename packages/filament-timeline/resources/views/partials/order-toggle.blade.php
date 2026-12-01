@php
    $orderLabel = $currentOrder === 'asc'
        ? __('filament-timeline::messages.Oldest first')
        : __('filament-timeline::messages.Newest first');
@endphp

<x-filament::icon-button
    :icon="$currentOrder === 'asc' ? 'heroicon-m-bars-arrow-up' : 'heroicon-m-bars-arrow-down'"
    :label="__('filament-timeline::messages.Order').': '.$orderLabel"
    :tooltip="$orderLabel"
    color="gray"
    wire:click="toggleOrder"
    data-timeline-order="{{ $currentOrder }}"
/>
