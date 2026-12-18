<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Support;

use Illuminate\Support\Str;
use Laravel\Ai\AiManager;
use Laravel\Ai\Enums\Lab;
use Throwable;

final class ChatModels
{
    /** Sentinel for “use the provider default model”. */
    public const Auto = 'auto';

    /**
     * Providers that serve only models of their own, with the names those models have. The others
     * (Azure, OpenRouter, Groq, …) may serve anyone's.
     *
     * @var array<string, string>
     */
    private const OWN_MODELS = [
        'openai' => '/^(gpt-|chatgpt-|o\d)/i',
        'anthropic' => '/^claude-/i',
        'gemini' => '/^(gemini-|gemma-)/i',
        'mistral' => '/^(mistral-|ministral-|magistral-|codestral-|pixtral-)/i',
    ];

    /**
     * The models the provider can answer with: the configured ones, or without any those laravel/ai knows for it.
     *
     * @return array<string, string>
     */
    public static function options(?string $current = null, Lab|string|null $provider = null): array
    {
        $configured = config('filament-ai.chat.models', []);
        $models = is_array($configured) && $configured !== [] ? $configured : self::knownFor($provider);

        $options = [
            self::Auto => __('filament-ai::ai.chat.model_auto'),
        ];

        foreach ($models as $key => $value) {
            if (is_string($key) && is_string($value) && $key !== self::Auto) {
                $options[$key] = $value;

                continue;
            }

            if (is_string($value) && $value !== '' && $value !== self::Auto) {
                $options[$value] = $value;
            }
        }

        if (
            filled($current)
            && $current !== self::Auto
            && ! array_key_exists($current, $options)
        ) {
            $options[$current] = $current;
        }

        return array_filter(
            $options,
            fn (string $id): bool => ! self::belongsToAnotherProvider($id, $provider),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * Whether the provider certainly cannot answer with this model, because it is the model of another one.
     */
    public static function belongsToAnotherProvider(?string $model, Lab|string|null $provider): bool
    {
        $provider = $provider instanceof Lab ? $provider->value : (string) $provider;

        if (blank($model) || ! array_key_exists($provider, self::OWN_MODELS) || preg_match(self::OWN_MODELS[$provider], $model) === 1) {
            return false;
        }

        foreach (self::OWN_MODELS as $pattern) {
            if (preg_match($pattern, $model) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private static function knownFor(Lab|string|null $provider): array
    {
        $provider = $provider instanceof Lab ? $provider->value : (string) $provider;

        if ($provider === '') {
            return [];
        }

        try {
            // A copy: the manager keeps the providers it makes, and this one has no API key of the subject yet.
            $textProvider = (clone app(AiManager::class))->textProvider($provider);

            return array_values(array_unique([
                $textProvider->defaultTextModel(),
                $textProvider->cheapestTextModel(),
                $textProvider->smartestTextModel(),
            ]));
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Select labels carry the full id for the open list and a short name for the closed trigger.
     *
     * @return array<string, string>
     */
    public static function selectOptions(?string $current = null, Lab|string|null $provider = null): array
    {
        $options = [];

        foreach (self::options($current, $provider) as $id => $label) {
            $options[$id] = self::optionHtml((string) $id, (string) $label);
        }

        return $options;
    }

    public static function optionHtml(string $id, string $label): string
    {
        $listLabel = $id === self::Auto ? $label : $id;

        return '<span class="filament-ai-model-option">'
            .'<span class="filament-ai-model-option-full">'.e($listLabel).'</span>'
            .'<span class="filament-ai-model-option-short">'.e(self::shortLabel($id, $label)).'</span>'
            .'</span>';
    }

    public static function shortLabel(string $id, ?string $configuredLabel = null): string
    {
        if ($id === self::Auto) {
            return (string) __('filament-ai::ai.chat.model_auto');
        }

        if (is_string($configuredLabel) && $configuredLabel !== '' && $configuredLabel !== $id) {
            return $configuredLabel;
        }

        $name = Str::contains($id, '/') ? Str::afterLast($id, '/') : $id;

        if (preg_match('/^claude-(haiku|sonnet|opus)-(\d+)-(\d+)/i', $name, $matches) === 1) {
            return ucfirst(strtolower($matches[1])).' '.$matches[2].'.'.$matches[3];
        }

        if (preg_match('/^gemini-(\d+(?:\.\d+)?)-([a-z]+)/i', $name, $matches) === 1) {
            return 'Gemini '.$matches[1].' '.ucfirst(strtolower($matches[2]));
        }

        if (preg_match('/^gpt-(.+)$/i', $name, $matches) === 1) {
            return 'GPT-'.str_replace('-', ' ', $matches[1]);
        }

        return $name;
    }

    public static function normalize(?string $model): string
    {
        $model = trim((string) $model);

        return $model === '' ? self::Auto : $model;
    }

    public static function toStored(?string $model): ?string
    {
        $model = trim((string) $model);

        if ($model === '' || $model === self::Auto) {
            return null;
        }

        return $model;
    }
}
