<?php

declare(strict_types=1);

namespace BeegoodIT\LaravelInitialsAvatar;

use Normalizer;

/**
 * The letters of an initials avatar: the first letters of the first and the last word
 * ("Roberto Vasquez Angel" → "RA"), or the first letters of a single word ("Octake" → "OC").
 * Words that start with no letter (digits, emoji, punctuation) are skipped; an email
 * address counts by its part before the "@". Upper case in any script; "?" when nothing is left.
 */
final class Initials
{
    public const string UNKNOWN = '?';

    public static function from(string $name, int $length = 2): string
    {
        $length = max(1, min(2, $length));
        $words = self::words($name);

        if ($words === []) {
            return self::UNKNOWN;
        }

        $first = $words[0];
        $last = $words[count($words) - 1];

        $letters = match (true) {
            $length === 1 => mb_substr($first, 0, 1),
            count($words) === 1 => self::firstLetters($first, $length),
            default => mb_substr($first, 0, 1).mb_substr($last, 0, 1),
        };

        return mb_strtoupper($letters);
    }

    /**
     * @return list<string>
     */
    private static function words(string $name): array
    {
        $name = trim(class_exists(Normalizer::class) ? (string) Normalizer::normalize($name) : $name);

        if (! str_contains($name, ' ') && str_contains($name, '@')) {
            $name = strstr($name, '@', true) ?: $name;
        }

        $parts = preg_split('/[\s._\-]+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_filter($parts, fn (string $part): bool => preg_match('/^\p{L}/u', $part) === 1));
    }

    private static function firstLetters(string $word, int $length): string
    {
        preg_match_all('/\p{L}\p{M}*/u', $word, $matches);

        return implode('', array_slice($matches[0], 0, $length));
    }
}
