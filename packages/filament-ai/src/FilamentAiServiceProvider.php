<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi;

use BeegoodIT\FilamentAi\Audit\AiAuditContext;
use BeegoodIT\FilamentAi\Audit\AuditAvailability;
use BeegoodIT\FilamentAi\Audit\AuditColumns;
use BeegoodIT\FilamentAi\Audit\Resolvers\AiConversationResolver;
use BeegoodIT\FilamentAi\Audit\Resolvers\AiInvocationResolver;
use BeegoodIT\FilamentAi\Audit\Resolvers\AiMcpTokenResolver;
use BeegoodIT\FilamentAi\Audit\Resolvers\AiModelResolver;
use BeegoodIT\FilamentAi\Audit\Resolvers\AiProviderResolver;
use BeegoodIT\FilamentAi\Audit\Resolvers\AiSourceResolver;
use BeegoodIT\FilamentAi\Audit\Resolvers\AiToolCallResolver;
use BeegoodIT\FilamentAi\Audit\Resolvers\AiToolResolver;
use BeegoodIT\FilamentAi\Audit\TrackToolCalls;
use BeegoodIT\FilamentAi\Capabilities\CapabilityRegistry;
use BeegoodIT\FilamentAi\Capabilities\FilamentAiCapabilityProvider;
use BeegoodIT\FilamentAi\Http\Middleware\ApplyMcpRateLimits;
use BeegoodIT\FilamentAi\Http\Middleware\AuthenticateMcpToken;
use BeegoodIT\FilamentAi\Mcp\FilamentAiMcpServer;
use BeegoodIT\FilamentAi\Services\AccessService;
use BeegoodIT\FilamentAi\Services\ToolContext;
use BeegoodIT\FilamentAi\Support\McpAvailability;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Laravel\Mcp\Facades\Mcp;

class FilamentAiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/filament-ai.php', 'filament-ai');

        $this->app->singleton(CapabilityRegistry::class, fn (): CapabilityRegistry => new CapabilityRegistry);
        $this->app->singleton(AccessService::class);
        $this->app->singleton(ToolContext::class);
        $this->app->scoped(AiAuditContext::class);
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'filament-ai');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'filament-ai');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->app->make(CapabilityRegistry::class)
            ->register(new FilamentAiCapabilityProvider);

        $this->registerMcpServer();
        $this->registerAudit();

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/filament-ai.php' => config_path('filament-ai.php'),
            ], 'filament-ai-config');

            $this->publishes([
                __DIR__.'/../resources/lang' => lang_path('vendor/filament-ai'),
            ], 'filament-ai-lang');

            if (method_exists($this, 'publishesMigrations')) {
                $this->publishesMigrations([
                    __DIR__.'/../database/migrations' => database_path('migrations'),
                ], 'filament-ai-migrations');
            } else {
                $this->publishes([
                    __DIR__.'/../database/migrations' => database_path('migrations'),
                ], 'filament-ai-migrations');
            }
        }
    }

    /**
     * With owen-it/laravel-auditing installed: its audit rows say which AI tool call a change came from.
     */
    private function registerAudit(): void
    {
        if (! AuditAvailability::installed()) {
            return;
        }

        config(['audit.resolvers' => array_merge((array) config('audit.resolvers', []), [
            AuditColumns::SOURCE => AiSourceResolver::class,
            AuditColumns::CONVERSATION => AiConversationResolver::class,
            AuditColumns::INVOCATION => AiInvocationResolver::class,
            AuditColumns::MCP_TOKEN => AiMcpTokenResolver::class,
            AuditColumns::TOOL => AiToolResolver::class,
            AuditColumns::TOOL_CALL => AiToolCallResolver::class,
            AuditColumns::PROVIDER => AiProviderResolver::class,
            AuditColumns::MODEL => AiModelResolver::class,
        ])]);

        Event::subscribe(TrackToolCalls::class);
    }

    private function registerMcpServer(): void
    {
        if (! McpAvailability::packagePresent()) {
            return;
        }

        if (! class_exists(Mcp::class)) {
            return;
        }

        $path = (string) config('filament-ai.mcp.path', '/ai/mcp');

        Mcp::web($path, FilamentAiMcpServer::class)
            ->middleware([
                AuthenticateMcpToken::class,
                ApplyMcpRateLimits::class,
            ]);
    }
}
