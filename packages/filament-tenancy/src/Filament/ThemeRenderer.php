<?php

namespace BeegoodIT\FilamentTenancy\Filament;

use Filament\Support\Colors\Color;

class ThemeRenderer
{
    /**
     * Generate the Blade template string for dynamic team theming via CSS variables.
     *
     * @param  string  $defaultPrimaryColor  Hex color string (e.g., '#00ffff')
     * @param  string|null  $defaultSecondaryColor  Optional hex color string
     * @return string Blade template string
     */
    public static function renderHook(string $defaultPrimaryColor, ?string $defaultSecondaryColor = null): string
    {
        return <<<'BLADE'
@php
    try {
        $tenant = filament()->getTenant();
        $primaryColor = $tenant?->primary_color;
        $secondaryColor = $tenant?->secondary_color;
        
        $cssVars = [];
        
        // Always set primary color (tenant or default)
        if ($primaryColor) {
            $primaryPalette = \Filament\Support\Colors\Color::hex($primaryColor);
        } else {
            $primaryPalette = \Filament\Support\Colors\Color::hex('{{ $defaultPrimaryColor }}');
        }
        foreach ($primaryPalette as $shade => $oklch) {
            $cssVars["--primary-{$shade}"] = $oklch;
        }
        
        // Set secondary color if exists
        if ($secondaryColor) {
            $secondaryPalette = \Filament\Support\Colors\Color::hex($secondaryColor);
            foreach ($secondaryPalette as $shade => $oklch) {
                $cssVars["--secondary-{$shade}"] = $oklch;
            }
        } else if ({{ $defaultSecondaryColor ? "'{$defaultSecondaryColor}'" : 'null' }}) {
            // Use default secondary color if provided
            $secondaryPalette = \Filament\Support\Colors\Color::hex('{{ $defaultSecondaryColor ?? '' }}');
            foreach ($secondaryPalette as $shade => $oklch) {
                $cssVars["--secondary-{$shade}"] = $oklch;
            }
        }
    } catch (\Throwable $e) {
        // Fallback to default primary color
        $cssVars = [];
        $primaryPalette = \Filament\Support\Colors\Color::hex('{{ $defaultPrimaryColor }}');
        foreach ($primaryPalette as $shade => $oklch) {
            $cssVars["--primary-{$shade}"] = $oklch;
        }
    }
@endphp
<style>
    :root {
        @foreach($cssVars as $var => $value)
        {{ $var }}: {{ $value }};
        @endforeach
    }
</style>
BLADE;
    }

    /**
     * Generate the Blade template string with proper variable substitution.
     * This method handles the Blade compilation correctly.
     *
     * @param  string  $defaultPrimaryColor  Hex color string (e.g., '#00ffff')
     * @param  string|null  $defaultSecondaryColor  Optional hex color string
     * @return string Blade template string ready for rendering
     */
    public static function getTemplate(string $defaultPrimaryColor, ?string $defaultSecondaryColor = null): string
    {
        // Escape the color strings for use in PHP strings
        $primaryColorEscaped = addslashes($defaultPrimaryColor);

        // Build secondary color section conditionally
        $secondarySection = '';
        if ($defaultSecondaryColor) {
            $secondaryColorEscaped = addslashes($defaultSecondaryColor);
            $secondarySection = <<<BLADE
        } else {
            // Use default secondary color if provided
            \$secondaryPalette = \\Filament\\Support\\Colors\\Color::hex('{$secondaryColorEscaped}');
            foreach (\$secondaryPalette as \$shade => \$oklch) {
                \$cssVars["--secondary-{\$shade}"] = \$oklch;
            }
        }
BLADE;
        } else {
            $secondarySection = "\n        }";
        }

        return <<<BLADE
@php
    try {
        \$tenant = filament()->getTenant();
        \$primaryColor = \$tenant?->primary_color;
        \$secondaryColor = \$tenant?->secondary_color;
        
        \$cssVars = [];
        
        // Always set primary color (tenant or default)
        if (\$primaryColor) {
            \$primaryPalette = \\Filament\\Support\\Colors\\Color::hex(\$primaryColor);
        } else {
            \$primaryPalette = \\Filament\\Support\\Colors\\Color::hex('{$primaryColorEscaped}');
        }
        foreach (\$primaryPalette as \$shade => \$oklch) {
            \$cssVars["--primary-{\$shade}"] = \$oklch;
        }
        
        // Set secondary color if exists
        if (\$secondaryColor) {
            \$secondaryPalette = \\Filament\\Support\\Colors\\Color::hex(\$secondaryColor);
            foreach (\$secondaryPalette as \$shade => \$oklch) {
                \$cssVars["--secondary-{\$shade}"] = \$oklch;
            }
{$secondarySection}
    } catch (\\Throwable \$e) {
        // Fallback to default primary color
        \$cssVars = [];
        \$primaryPalette = \\Filament\\Support\\Colors\\Color::hex('{$primaryColorEscaped}');
        foreach (\$primaryPalette as \$shade => \$oklch) {
            \$cssVars["--primary-{\$shade}"] = \$oklch;
        }
    }
@endphp
<style>
    :root {
        @foreach(\$cssVars as \$var => \$value)
        {{\$var}}: {{\$value}};
        @endforeach
    }
</style>
BLADE;
    }
}
