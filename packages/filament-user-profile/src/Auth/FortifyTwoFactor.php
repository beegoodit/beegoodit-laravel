<?php

namespace BeegoodIT\FilamentUserProfile\Auth;

use Closure;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\Contracts\MultiFactorAuthenticationProvider;
use Filament\Forms\Components\OneTimeCodeInput;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use SensitiveParameter;

/**
 * Lets Filament's login ask for the two-factor code, while Fortify keeps the secrets and checks the codes.
 */
class FortifyTwoFactor implements MultiFactorAuthenticationProvider
{
    private const MAX_ATTEMPTS = 5;

    private const ATTEMPTS_DECAY_SECONDS = 60;

    public function __construct(private readonly TwoFactorAuthenticationProvider $codes) {}

    /**
     * A user model without Fortify's trait, or a users table without its columns, counts as off.
     */
    public function isEnabled(Authenticatable $user): bool
    {
        return $user instanceof Model
            && method_exists($user, 'hasEnabledTwoFactorAuthentication')
            && array_key_exists('two_factor_secret', $user->getAttributes())
            && $user->hasEnabledTwoFactorAuthentication();
    }

    /**
     * @return list<string>
     */
    public function recoveryCodes(Authenticatable $user): array
    {
        return $this->isEnabled($user) && method_exists($user, 'recoveryCodes') ? array_values($user->recoveryCodes()) : [];
    }

    public function getId(): string
    {
        return 'fortify';
    }

    public function getLoginFormLabel(): string
    {
        return __('filament-user-profile::auth.two_factor.login_label');
    }

    /**
     * Two-factor is managed on the package's own page, /me/two-factor.
     *
     * @return array<Component | Action>
     */
    public function getManagementSchemaComponents(): array
    {
        return [];
    }

    /**
     * @return array<Component | Action>
     */
    public function getChallengeFormComponents(Authenticatable $user): array
    {
        return [
            OneTimeCodeInput::make('code')
                ->label(__('filament-user-profile::auth.two_factor.code_label'))
                ->validationAttribute(__('filament-user-profile::auth.two_factor.code_attribute'))
                ->belowContent($this->switchAction('useRecoveryCode', true))
                ->visible(fn (Get $get): bool => ! $get('useRecoveryCode'))
                ->required()
                ->rule(fn (): Closure => $this->rule($user, $this->isValidCode(...), 'code_invalid')),
            TextInput::make('recoveryCode')
                ->label(__('filament-user-profile::auth.two_factor.recovery_code_label'))
                ->validationAttribute(__('filament-user-profile::auth.two_factor.recovery_code_attribute'))
                ->belowContent($this->switchAction('useCode', false))
                ->autocomplete('off')
                ->visible(fn (Get $get): bool => (bool) $get('useRecoveryCode'))
                ->required()
                ->rule(fn (): Closure => $this->rule($user, $this->useRecoveryCode(...), 'recovery_code_invalid')),
        ];
    }

    /**
     * A validation rule that accepts a code from the app or a recovery code, which is then used up.
     */
    public function codeOrRecoveryCodeRule(Authenticatable $user): Closure
    {
        return $this->rule(
            $user,
            fn (Authenticatable $user, string $code): bool => preg_match('/^\d{6}$/', $code) === 1
                ? $this->isValidCode($user, $code)
                : $this->useRecoveryCode($user, $code),
            'code_invalid',
        );
    }

    /**
     * Too many wrong answers in a minute block the user's further ones, wherever they come from.
     *
     * @param  Closure(Authenticatable, string): bool  $accepts
     */
    public function rule(Authenticatable $user, Closure $accepts, string $message): Closure
    {
        return function (string $attribute, #[SensitiveParameter] mixed $value, Closure $fail) use ($user, $accepts, $message): void {
            if (blank($value)) {
                return;
            }

            $error = $this->throttle($user, fn (): bool => is_string($value) && $accepts($user, trim($value)), $message);

            if ($error !== null) {
                $fail($error);
            }
        };
    }

    /**
     * Runs one attempt under the user's limit and returns the message to show, or null when it was accepted.
     * The attempt is counted before it runs, so attempts sent at the same moment cannot all slip under the limit.
     *
     * @param  Closure(): bool  $attempt
     */
    public function throttle(Authenticatable $user, Closure $attempt, string $message): ?string
    {
        $key = 'filament-user-profile:two-factor:'.$user::class.':'.$user->getAuthIdentifier();

        if (RateLimiter::hit($key, self::ATTEMPTS_DECAY_SECONDS) > self::MAX_ATTEMPTS) {
            return __('filament-user-profile::auth.two_factor.throttled', ['seconds' => RateLimiter::availableIn($key)]);
        }

        if ($attempt()) {
            RateLimiter::clear($key);

            return null;
        }

        return __('filament-user-profile::auth.two_factor.'.$message);
    }

    private function isValidCode(Authenticatable $user, #[SensitiveParameter] string $code): bool
    {
        if (! $user instanceof Model || ! $this->isEnabled($user)) {
            return false;
        }

        return $this->codes->verify(Fortify::currentEncrypter()->decrypt($user->getAttribute('two_factor_secret')), $code);
    }

    /**
     * Each recovery code works once. The row is locked, so two sign-ins at the same moment cannot both use it.
     */
    private function useRecoveryCode(Authenticatable $user, #[SensitiveParameter] string $code): bool
    {
        if (! $user instanceof Model || ! $this->isEnabled($user)) {
            return false;
        }

        return $user->getConnection()->transaction(function () use ($user, $code): bool {
            $current = $user->newQueryWithoutScopes()->lockForUpdate()->find($user->getKey());

            if (! $current instanceof Authenticatable || ! method_exists($current, 'recoveryCodes') || ! method_exists($current, 'replaceRecoveryCode')) {
                return false;
            }

            foreach ($current->recoveryCodes() as $recoveryCode) {
                if (hash_equals((string) $recoveryCode, $code)) {
                    $current->replaceRecoveryCode($recoveryCode);

                    return true;
                }
            }

            return false;
        });
    }

    private function switchAction(string $name, bool $useRecoveryCode): Action
    {
        return Action::make($name)
            ->label(__('filament-user-profile::auth.two_factor.'.($useRecoveryCode ? 'use_recovery_code' : 'use_code')))
            ->link()
            ->action(fn (Set $set): mixed => $set('useRecoveryCode', $useRecoveryCode));
    }
}
