<?php

namespace BeegoodIT\FilamentTenancy\Models\Concerns;

/**
 * The Team description: rich text per locale, stored as JSON in `description`.
 *
 * Makes the column saveable and cast without the app's model having to list it.
 */
trait HasDescription
{
    public function initializeHasDescription(): void
    {
        $this->mergeCasts(['description' => 'array']);

        // An unguarded model ($guarded = []) accepts every column already; giving
        // it a fillable list would lock all its other columns.
        if ($this->getFillable() !== [] || $this->getGuarded() === ['*']) {
            $this->mergeFillable(['description']);
        }
    }

    /**
     * The description as plain text in the given locale (default: current),
     * falling back to the app's fallback locale, then to any locale that has text.
     */
    public function getDescriptionText(?string $locale = null): ?string
    {
        $descriptions = $this->getAttribute('description');

        if (! is_array($descriptions)) {
            return null;
        }

        $candidates = array_unique(array_filter([
            $locale ?? app()->getLocale(),
            config('app.fallback_locale'),
            ...array_keys($descriptions),
        ]));

        foreach ($candidates as $candidate) {
            $text = $this->plainDescription($descriptions[$candidate] ?? null);

            if ($text !== null) {
                return $text;
            }
        }

        return null;
    }

    private function plainDescription(mixed $html): ?string
    {
        if (! is_string($html)) {
            return null;
        }

        $text = html_entity_decode(strip_tags(preg_replace('/<\/(p|div|li|h[1-6])>|<br\s*\/?>/i', ' ', $html) ?? $html), ENT_QUOTES | ENT_HTML5);
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return $text === '' ? null : $text;
    }
}
