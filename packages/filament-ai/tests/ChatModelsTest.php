<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Tests;

use BeegoodIT\FilamentAi\Services\ProviderErrorPresenter;
use BeegoodIT\FilamentAi\Support\ChatModels;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Laravel\Ai\AiManager;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;

class ChatModelsTest extends TestCase
{
    #[Test]
    public function it_builds_options_with_auto_first(): void
    {
        config([
            'filament-ai.chat.models' => [
                'gpt-4o-mini',
                'claude-sonnet-4-5',
            ],
        ]);

        $this->assertSame([
            ChatModels::Auto => 'Auto',
            'gpt-4o-mini' => 'gpt-4o-mini',
            'claude-sonnet-4-5' => 'claude-sonnet-4-5',
        ], ChatModels::options());
    }

    #[Test]
    public function it_includes_current_model_when_missing_from_config(): void
    {
        config([
            'filament-ai.chat.models' => [
                'gpt-4o-mini',
            ],
        ]);

        $options = ChatModels::options('custom-model');

        $this->assertArrayHasKey('custom-model', $options);
        $this->assertSame('custom-model', $options['custom-model']);
    }

    #[Test]
    public function it_shortens_known_model_ids_for_the_closed_trigger(): void
    {
        $this->assertSame('Auto', ChatModels::shortLabel(ChatModels::Auto));
        $this->assertSame('GPT-4o mini', ChatModels::shortLabel('gpt-4o-mini'));
        $this->assertSame('GPT-4.1', ChatModels::shortLabel('openai/gpt-4.1'));
        $this->assertSame('Sonnet 4.5', ChatModels::shortLabel('claude-sonnet-4-5'));
        $this->assertSame('Gemini 2.5 Flash', ChatModels::shortLabel('gemini-2.5-flash'));
        $this->assertSame('Fast', ChatModels::shortLabel('gpt-4o', 'Fast'));
        $this->assertSame('custom-model', ChatModels::shortLabel('custom-model'));
    }

    #[Test]
    public function it_puts_the_full_id_and_the_short_name_in_the_select_label(): void
    {
        $html = ChatModels::optionHtml('claude-sonnet-4-5', 'claude-sonnet-4-5');

        $this->assertStringContainsString('filament-ai-model-option-full', $html);
        $this->assertStringContainsString('claude-sonnet-4-5', $html);
        $this->assertStringContainsString('filament-ai-model-option-short', $html);
        $this->assertStringContainsString('Sonnet 4.5', $html);
        $this->assertStringNotContainsString('<b>', ChatModels::optionHtml('a<b>', 'a<b>'));
        $this->assertStringContainsString('a&lt;b&gt;', ChatModels::optionHtml('a<b>', 'a<b>'));
    }

    #[Test]
    public function it_normalizes_blank_to_auto_and_stores_null(): void
    {
        $this->assertSame(ChatModels::Auto, ChatModels::normalize(null));
        $this->assertSame(ChatModels::Auto, ChatModels::normalize(''));
        $this->assertSame('gpt-4o', ChatModels::normalize('gpt-4o'));
        $this->assertNull(ChatModels::toStored(ChatModels::Auto));
        $this->assertNull(ChatModels::toStored(''));
        $this->assertSame('gpt-4o', ChatModels::toStored('gpt-4o'));
    }

    #[Test]
    public function it_leaves_out_the_models_of_another_provider(): void
    {
        config(['filament-ai.chat.models' => ['gpt-4o-mini', 'claude-sonnet-4-5', 'gemini-2.5-pro', 'in-house']]);

        $this->assertSame(['auto', 'gpt-4o-mini', 'in-house'], array_keys(ChatModels::options('claude-opus-4-5', 'openai')));
        $this->assertSame(['auto', 'claude-sonnet-4-5', 'in-house'], array_keys(ChatModels::options(null, 'anthropic')));
        $this->assertCount(5, ChatModels::options(null, 'openrouter'));
    }

    #[Test]
    public function without_a_list_it_offers_the_models_known_for_the_provider_and_keeps_no_provider_without_key(): void
    {
        config(['filament-ai.chat.models' => [], 'ai.providers.anthropic.key' => null]);
        $models = array_keys(ChatModels::options(null, 'anthropic'));

        config(['ai.providers.anthropic.key' => 'key-of-the-team']);
        $provider = app(AiManager::class)->textProvider('anthropic');

        $this->assertContains($provider->defaultTextModel(), $models);
        $this->assertContains($provider->smartestTextModel(), $models);
        $this->assertSame('key-of-the-team', $provider->providerCredentials()['key']);
        $this->assertSame(['auto'], array_keys(ChatModels::options(null, 'no-such-provider')));
    }

    #[Test]
    #[DataProvider('modelsAndProviders')]
    public function it_knows_whose_model_it_is(?string $model, string $provider, bool $belongsToAnother): void
    {
        $this->assertSame($belongsToAnother, ChatModels::belongsToAnotherProvider($model, $provider));
    }

    /**
     * @return array<string, array{?string, string, bool}>
     */
    public static function modelsAndProviders(): array
    {
        return [
            'own model' => ['gpt-5', 'openai', false],
            'claude on openai' => ['claude-haiku-4-5', 'openai', true],
            'gpt on anthropic' => ['gpt-5', 'anthropic', true],
            'a fine-tuned model' => ['ft:gpt-4o:acme', 'openai', false],
            'a provider serving anyones models' => ['claude-haiku-4-5', 'bedrock', false],
            'auto' => [null, 'openai', false],
        ];
    }

    #[Test]
    public function a_model_the_provider_does_not_know_is_named_as_the_reason(): void
    {
        $notFound = new RequestException(new Response(new PsrResponse(404)));
        $serverError = new RequestException(new Response(new PsrResponse(500)));
        $presenter = app(ProviderErrorPresenter::class);

        $this->assertSame(__('filament-ai::ai.chat.errors.unknown_model'), $presenter->present($notFound));
        $this->assertSame(__('filament-ai::ai.chat.errors.unknown_model'), $presenter->present(new RuntimeException('Failed', 0, $notFound)));
        $this->assertStringContainsString('500', $presenter->present($serverError));
    }
}
