<div class="min-w-0">
    @include('filament-timeline::partials.styles')

    @if ($showsOrderToggle)
        <div class="mb-4 flex justify-end">
            @include('filament-timeline::partials.order-toggle')
        </div>
    @endif

    <div class="relative group/container min-w-0 overflow-hidden">
        @if ($direction === 'horizontal')
            @include('filament-timeline::partials.horizontal')
        @else
            @include('filament-timeline::partials.vertical')
        @endif
    </div>
</div>
