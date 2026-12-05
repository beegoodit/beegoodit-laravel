<?php

declare(strict_types=1);

namespace BeegoodIT\LaravelInitialsAvatar\Tests\Unit;

use BeegoodIT\LaravelInitialsAvatar\Initials;
use BeegoodIT\LaravelInitialsAvatar\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class InitialsTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function names(): array
    {
        return [
            'first and last word' => ['Roberto Vasquez Angel', 'RA'],
            'two words' => ['Jane Miller', 'JM'],
            'letters with spaces' => ['R P', 'RP'],
            'one word' => ['Octake', 'OC'],
            'lower case' => ['jane miller', 'JM'],
            'umlaut' => ['ölz bäcker', 'ÖB'],
            'one word with umlaut' => ['Ölz', 'ÖL'],
            'decomposed umlaut' => ["O\u{0308}lz", 'ÖL'],
            'accents' => ['Élodie Dupré', 'ÉD'],
            'cyrillic' => ['иван петров', 'ИП'],
            'leading digits skipped' => ['42 Facts Team', 'FT'],
            'emoji skipped' => ['🎉 Party Crew', 'PC'],
            'hyphenated' => ['Jean-Luc Picard', 'JP'],
            'email address' => ['jane.miller@example.com', 'JM'],
            'extra spaces' => ['  Jane   Miller  ', 'JM'],
            'only digits' => ['2026', '?'],
            'empty' => ['', '?'],
        ];
    }

    #[DataProvider('names')]
    public function test_letters_for_a_name(string $name, string $expected): void
    {
        $this->assertSame($expected, Initials::from($name));
    }

    public function test_one_letter_when_configured(): void
    {
        $this->assertSame('R', Initials::from('Roberto Vasquez', 1));
        $this->assertSame('O', Initials::from('Octake', 1));
    }
}
