<?php

namespace BeegoodIT\FilamentI18n\Filament\Forms\Components;

use Filament\Forms\Components\Field;

/**
 * A time zone picker on a map (Leaflet, region data published to public/data/), a select on small screens.
 */
class TimezonePicker extends Field
{
    protected string $view = 'filament-i18n::components.timezone-picker';
}
