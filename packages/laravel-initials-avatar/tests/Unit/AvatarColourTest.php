<?php

declare(strict_types=1);

namespace BeegoodIT\LaravelInitialsAvatar\Tests\Unit;

use BeegoodIT\LaravelInitialsAvatar\AvatarColour;
use BeegoodIT\LaravelInitialsAvatar\Tests\TestCase;

class AvatarColourTest extends TestCase
{
    private const array PALETTE = ['#b91c1c', '#15803d', '#1d4ed8', '#6d28d9'];

    public function test_the_same_name_always_gets_the_same_colour_from_the_palette(): void
    {
        $colour = AvatarColour::forName('Jane Miller', self::PALETTE);

        $this->assertContains($colour, self::PALETTE);
        $this->assertSame($colour, AvatarColour::forName('jane miller ', self::PALETTE));
    }

    public function test_different_names_spread_over_the_palette(): void
    {
        $colours = array_map(fn (int $i): string => AvatarColour::forName('Person '.$i, self::PALETTE), range(1, 40));

        $this->assertCount(count(self::PALETTE), array_unique($colours));
    }

    public function test_text_stays_readable_on_light_and_dark_colours(): void
    {
        $this->assertSame(AvatarColour::DARK_TEXT, AvatarColour::textOn('#fde047'));
        $this->assertSame(AvatarColour::DARK_TEXT, AvatarColour::textOn('#ffffff'));
        $this->assertSame(AvatarColour::LIGHT_TEXT, AvatarColour::textOn('#1d4ed8'));
        $this->assertSame(AvatarColour::LIGHT_TEXT, AvatarColour::textOn('#000000'));
    }

    public function test_only_hex_colours_are_accepted(): void
    {
        $this->assertSame('#aabbcc', AvatarColour::normalise('#ABC'));
        $this->assertSame('#1d4ed8', AvatarColour::normalise('1D4ED8'));
        $this->assertNull(AvatarColour::normalise('oklch(0.6 0.2 250)'));
        $this->assertNull(AvatarColour::normalise('red'));
        $this->assertNull(AvatarColour::normalise(null));
    }
}
