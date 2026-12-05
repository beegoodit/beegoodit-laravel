<?php

declare(strict_types=1);

namespace BeegoodIT\LaravelInitialsAvatar;

/**
 * An initials avatar as SVG, drawn by the app. As a `data:` address it travels inside the
 * page: nothing is fetched, and no name goes to an outside service.
 */
final readonly class InitialsAvatar
{
    private const int SIZE = 64;

    public function __construct(
        public string $initials,
        public string $background,
        public string $text,
        public string $fontFamily = 'ui-sans-serif, system-ui, sans-serif',
    ) {}

    /**
     * @param  string|null  $colour  the owner's own colour; it wins when it is a valid hex colour
     */
    public static function for(string $name, ?string $colour = null): self
    {
        $background = AvatarColour::normalise($colour)
            ?? AvatarColour::forName($name, self::palette());

        return new self(
            initials: Initials::from($name, (int) config('initials-avatar.length', 2)),
            background: $background,
            text: AvatarColour::textOn($background),
            fontFamily: (string) config('initials-avatar.font_family', 'ui-sans-serif, system-ui, sans-serif'),
        );
    }

    public function svg(): string
    {
        $size = self::SIZE;
        $fontSize = mb_strlen($this->initials) > 1 ? 26 : 32;

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$size.' '.$size.'" width="'.$size.'" height="'.$size.'">'
            .'<rect width="100%" height="100%" fill="'.self::escape($this->background).'"/>'
            .'<text x="50%" y="50%" dy=".35em" text-anchor="middle" font-family="'.self::escape($this->fontFamily).'"'
            .' font-size="'.$fontSize.'" font-weight="600" fill="'.self::escape($this->text).'">'
            .self::escape($this->initials)
            .'</text></svg>';
    }

    public function dataUri(): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($this->svg());
    }

    /**
     * @return list<string>
     */
    private static function palette(): array
    {
        $palette = config('initials-avatar.palette', []);

        return is_array($palette) ? array_values(array_filter($palette, is_string(...))) : [];
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8');
    }
}
