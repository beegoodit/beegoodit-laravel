<?php

declare(strict_types=1);

namespace BeegoodIT\LaravelInitialsAvatar;

/**
 * The colours of an initials avatar: the owner's own colour if it has a valid one,
 * otherwise one from the palette chosen by the name, so the same name always gets
 * the same colour. The text is white or near-black, whichever contrasts more (WCAG).
 */
final class AvatarColour
{
    public const string LIGHT_TEXT = '#ffffff';

    public const string DARK_TEXT = '#111827';

    /**
     * @param  list<string>  $palette
     */
    public static function forName(string $name, array $palette): string
    {
        $palette = array_values(array_filter(array_map(self::normalise(...), $palette)));

        if ($palette === []) {
            return '#4b5563';
        }

        $key = mb_strtolower(trim($name));

        return $palette[crc32($key) % count($palette)];
    }

    /**
     * A colour as `#rrggbb`, or null when it is not a hex colour.
     */
    public static function normalise(?string $colour): ?string
    {
        $colour = strtolower(trim((string) $colour));

        if (preg_match('/^#?([0-9a-f]{3})$/', $colour, $short) === 1) {
            return '#'.implode('', array_map(fn (string $digit): string => $digit.$digit, str_split($short[1])));
        }

        if (preg_match('/^#?([0-9a-f]{6})$/', $colour, $long) === 1) {
            return '#'.$long[1];
        }

        return null;
    }

    public static function textOn(string $background): string
    {
        $luminance = self::luminance($background);
        $againstLight = 1.05 / ($luminance + 0.05);
        $againstDark = ($luminance + 0.05) / (self::luminance(self::DARK_TEXT) + 0.05);

        return $againstLight >= $againstDark ? self::LIGHT_TEXT : self::DARK_TEXT;
    }

    private static function luminance(string $hex): float
    {
        $hex = self::normalise($hex) ?? '#000000';
        $channels = array_map(
            function (string $pair): float {
                $value = hexdec($pair) / 255;

                return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            },
            str_split(substr($hex, 1), 2),
        );

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }
}
