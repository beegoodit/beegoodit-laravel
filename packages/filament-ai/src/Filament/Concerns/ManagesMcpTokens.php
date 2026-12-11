<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Filament\Concerns;

use BeegoodIT\FilamentAi\Audit\AiChanges;
use BeegoodIT\FilamentAi\Audit\AuditAvailability;
use BeegoodIT\FilamentAi\Audit\AuditColumns;
use BeegoodIT\FilamentAi\Audit\RevertAiChanges;
use BeegoodIT\FilamentAi\Filament\FilamentAiPlugin;
use BeegoodIT\FilamentAi\Models\McpToken;
use BeegoodIT\FilamentAi\Support\FilamentAi;
use BeegoodIT\FilamentAi\Support\McpAvailability;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Size;
use Illuminate\Support\Collection;

trait ManagesMcpTokens
{
    use NotifiesAboutRevert;

    public string $newMcpTokenLabel = '';

    public ?string $plainMcpToken = null;

    /**
     * False when the plugin on the current panel switched remote MCP off.
     * Hosts that copy this package without the plugin class always offer it.
     */
    public function offersRemoteMcp(): bool
    {
        if (! class_exists(FilamentAiPlugin::class)) {
            return true;
        }

        return FilamentAiPlugin::current()?->hasRemoteMcp() ?? true;
    }

    /**
     * @return Collection<int, McpToken>
     */
    public function getMcpTokensProperty(): Collection
    {
        if (! McpAvailability::packagePresent()) {
            return collect();
        }

        return McpToken::query()
            ->forTenant(FilamentAi::subject())
            ->latest('id')
            ->with('createdBy')
            ->get();
    }

    public function mcpConnectionSnippet(): string
    {
        $path = (string) config('filament-ai.mcp.path', '/ai/mcp');
        $url = url($path);
        $prefix = (string) config('filament-ai.mcp.token_prefix', 'fa_mcp_');
        $serverKey = (string) config('filament-ai.mcp.server_name', 'filament-ai');

        return <<<JSON
{
  "mcpServers": {
    "{$serverKey}": {
      "url": "{$url}",
      "headers": {
        "Authorization": "Bearer {$prefix}PASTE_TOKEN_HERE"
      }
    }
  }
}
JSON;
    }

    public function createMcpToken(): void
    {
        $this->issueMcpToken(McpToken::SCOPE_READ);
    }

    public function createMcpWriteToken(): void
    {
        $this->issueMcpToken(McpToken::SCOPE_WRITE);
    }

    protected function issueMcpToken(string $scope): void
    {
        if (! McpAvailability::packagePresent() || ! $this->offersRemoteMcp()) {
            return;
        }

        $label = trim($this->newMcpTokenLabel);

        if ($label === '') {
            Notification::make()
                ->title(__('filament-ai::ai.mcp.token_label_required'))
                ->danger()
                ->send();

            return;
        }

        $user = auth()->user();

        if ($user === null) {
            Notification::make()
                ->title(__('filament-ai::ai.mcp.token_auth_required'))
                ->danger()
                ->send();

            return;
        }

        $authId = $user->getAuthIdentifier();

        $issued = McpToken::issue(
            label: $label,
            subject: FilamentAi::subject(),
            createdByUserId: is_int($authId) || is_string($authId) ? $authId : null,
            scope: $scope,
        );

        $this->plainMcpToken = $issued['plain'];
        $this->newMcpTokenLabel = '';

        Notification::make()
            ->title(__('filament-ai::ai.mcp.token_created_title'))
            ->success()
            ->send();
    }

    public function revokeMcpToken(int $tokenId): void
    {
        if (! McpAvailability::packagePresent()) {
            return;
        }

        $token = McpToken::query()
            ->forTenant(FilamentAi::subject())
            ->whereKey($tokenId)
            ->first();

        if ($token === null) {
            return;
        }

        $token->revoke();

        Notification::make()
            ->title(__('filament-ai::ai.mcp.token_revoked_notice'))
            ->success()
            ->send();
    }

    /**
     * How many changes made with this token can still be reverted; null while nothing is recorded.
     */
    public function mcpTokenOpenChanges(McpToken $token): ?int
    {
        if (! AuditAvailability::ready()) {
            return null;
        }

        return app(AiChanges::class)->forMcpToken($token->getKey())->whereNull(AuditColumns::REVERTED_AT)->count();
    }

    /**
     * Takes back everything that was changed with one of this owner's tokens (argument `token`).
     */
    public function revertMcpTokenChangesAction(): Action
    {
        return Action::make('revertMcpTokenChanges')
            ->label(__('filament-ai::ai.audit.revert_all'))
            ->link()
            ->size(Size::Small)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(__('filament-ai::ai.audit.revert_token_heading'))
            ->modalDescription(fn (array $arguments): string => trans_choice(
                'filament-ai::ai.audit.revert_description',
                $count = $this->mcpTokenForRevert($arguments) instanceof McpToken
                    ? (int) $this->mcpTokenOpenChanges($this->mcpTokenForRevert($arguments))
                    : 0,
                ['count' => $count],
            ))
            ->action(function (array $arguments): void {
                $token = $this->mcpTokenForRevert($arguments);
                $user = auth()->user();

                if (! $token instanceof McpToken || $user === null || ! AuditAvailability::ready()) {
                    return;
                }

                $this->notifyAboutRevert(
                    app(RevertAiChanges::class)->handle(app(AiChanges::class)->forMcpToken($token->getKey()), $user),
                );
            });
    }

    /**
     * Only a token of the current owner, whatever id the client sent.
     *
     * @param  array<string, mixed>  $arguments
     */
    protected function mcpTokenForRevert(array $arguments): ?McpToken
    {
        $tokenId = $arguments['token'] ?? null;

        if (! is_scalar($tokenId) || ! McpAvailability::packagePresent()) {
            return null;
        }

        return McpToken::query()->forTenant(FilamentAi::subject())->whereKey($tokenId)->first();
    }
}
