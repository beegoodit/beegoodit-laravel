<?php

declare(strict_types=1);

namespace BeegoodIT\LaravelInitialsAvatar\Tests\Unit;

use BeegoodIT\LaravelInitialsAvatar\AvatarColour;
use BeegoodIT\LaravelInitialsAvatar\InitialsAvatar;
use BeegoodIT\LaravelInitialsAvatar\Tests\TestCase;

class InitialsAvatarTest extends TestCase
{
    public function test_an_avatar_is_an_inline_svg_with_the_initials_and_no_address_outside(): void
    {
        $avatar = InitialsAvatar::for('Jane Miller');
        $uri = $avatar->dataUri();

        $this->assertStringStartsWith('data:image/svg+xml;base64,', $uri);
        $svg = base64_decode(substr($uri, strlen('data:image/svg+xml;base64,')), true);

        $this->assertIsString($svg);
        $this->assertStringContainsString('>JM</text>', $svg);
        $this->assertStringNotContainsString('Jane', $svg);
        $this->assertDoesNotMatchRegularExpression('#https?://(?!www\.w3\.org/2000/svg)#', $svg);
    }

    public function test_the_owners_own_colour_wins_with_readable_text(): void
    {
        $avatar = InitialsAvatar::for('Jane Miller', '#fde047');

        $this->assertSame('#fde047', $avatar->background);
        $this->assertSame(AvatarColour::DARK_TEXT, $avatar->text);
    }

    public function test_an_invalid_own_colour_falls_back_to_the_colour_of_the_name(): void
    {
        $this->assertSame(
            InitialsAvatar::for('Jane Miller')->background,
            InitialsAvatar::for('Jane Miller', 'oklch(0.6 0.2 250)')->background,
        );
    }

    public function test_the_palette_comes_from_the_config(): void
    {
        config(['initials-avatar.palette' => ['#123456']]);

        $this->assertSame('#123456', InitialsAvatar::for('Anyone')->background);
    }

    public function test_markup_in_values_is_escaped(): void
    {
        $svg = (new InitialsAvatar('<A', '#000000"/><script>', '#fff', 'x" onload="alert(1)'))->svg();

        $this->assertStringNotContainsString('<script>', $svg);
        $this->assertStringNotContainsString('" onload="', $svg);
        $this->assertStringContainsString('&lt;A', $svg);
    }
}
