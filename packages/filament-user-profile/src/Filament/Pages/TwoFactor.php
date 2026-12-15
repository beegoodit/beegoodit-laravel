<?php

namespace BeegoodIT\FilamentUserProfile\Filament\Pages;

use BeegoodIT\FilamentUserProfile\Auth\FortifyTwoFactor;
use BeegoodIT\FilamentUserProfile\UserProfileHelper;
use Closure;
use Exception;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use Symfony\Component\HttpFoundation\Response;

class TwoFactor extends Page implements HasForms
{
    use InteractsWithForms;

    #[Locked]
    public bool $twoFactorEnabled = false;

    #[Locked]
    public bool $requiresConfirmation = false;

    #[Locked]
    public string $qrCodeSvg = '';

    #[Locked]
    public string $manualSetupKey = '';

    public bool $showModal = false;

    public bool $showVerificationStep = false;

    #[Validate('required|string|size:6', onUpdate: false)]
    public string $code = '';

    /**
     * Filled only right after the setup or once the user has confirmed who they are: public properties reach the browser.
     *
     * @var array<int, string>
     */
    #[Locked]
    public array $recoveryCodes = [];

    /**
     * Without confirmation, the setup is done when it starts; its recovery codes are shown once, when the dialog closes.
     */
    #[Locked]
    public bool $setupWithoutConfirmation = false;

    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-shield-check';

    protected string $view = 'filament-user-profile::pages.two-factor';

    protected static ?string $title = 'Two-Factor Authentication';

    protected static ?string $navigationLabel = 'Two-Factor Authentication';

    protected static ?int $navigationSort = 4;

    public static function getNavigationLabel(): string
    {
        return __('filament-user-profile::messages.Two-Factor Authentication');
    }

    // This page is in a non-tenant panel, so isTenanted() is not needed

    public static function getSlug(?Panel $panel = null): string
    {
        return 'two-factor';
    }

    // Routes are registered by the UserProfilePanelProvider

    public static function getUrl(array $parameters = [], bool $isAbsolute = true, ?string $panel = null, ?\Illuminate\Database\Eloquent\Model $tenant = null, bool $shouldGuessMissingParameters = false, ?string $configuration = null): string
    {
        // Use the user-profile panel (no tenant)
        $panel ??= 'me';

        return parent::getUrl($parameters, $isAbsolute, $panel);
    }

    public function getHeading(): string
    {
        return __('filament-user-profile::messages.Two-Factor Authentication');
    }

    public function getSubheading(): ?string
    {
        return __('filament-user-profile::messages.Add additional security to your account');
    }

    /**
     * Mount the component.
     */
    public function mount(DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void
    {
        abort_unless(Features::enabled(Features::twoFactorAuthentication()), Response::HTTP_FORBIDDEN);

        // Check if database columns exist (fallback for direct URL access)
        if (! UserProfileHelper::hasTwoFactorColumns()) {
            Notification::make()
                ->danger()
                ->title(__('filament-user-profile::messages.Database Migration Required'))
                ->body(__('filament-user-profile::messages.The two-factor authentication columns are missing from the users table. Please run: php artisan vendor:publish --tag=filament-user-profile-migrations && php artisan migrate'))
                ->persistent()
                ->send();

            // Still allow page to load but it won't be functional
            $this->twoFactorEnabled = false;
            $this->requiresConfirmation = false;

            return;
        }

        $user = Auth::user();

        // A setup that was started and never confirmed.
        if (Fortify::confirmsTwoFactorAuthentication() && filled($user->getAttribute('two_factor_secret')) && blank($user->getAttribute('two_factor_confirmed_at'))) {
            $disableTwoFactorAuthentication($user);
        }

        $this->twoFactorEnabled = $this->checkTwoFactorEnabled($user);
        $this->requiresConfirmation = Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm');
    }

    private function checkTwoFactorEnabled(Authenticatable $user): bool
    {
        return app(FortifyTwoFactor::class)->isEnabled($user);
    }

    /**
     * Enable two-factor authentication for the user.
     */
    public function enable(EnableTwoFactorAuthentication $enableTwoFactorAuthentication): void
    {
        $user = Auth::user();

        // The setup shows the secret, so it must not open again for a user who already has two-factor on.
        abort_if($this->checkTwoFactorEnabled($user), Response::HTTP_FORBIDDEN);

        try {
            $enableTwoFactorAuthentication($user);

            if (! $this->requiresConfirmation) {
                $this->twoFactorEnabled = $this->checkTwoFactorEnabled($user);
                $this->setupWithoutConfirmation = $this->twoFactorEnabled;
            }

            $this->loadSetupData();

            $this->showModal = true;
        } catch (\Illuminate\Database\QueryException $e) {
            // Check if it's a missing column error
            if (str_contains($e->getMessage(), 'column') && str_contains($e->getMessage(), 'two_factor')) {
                Notification::make()
                    ->danger()
                    ->title(__('Database Migration Required'))
                    ->body(__('The two-factor authentication columns are missing from the users table. Please run: php artisan vendor:publish --tag=filament-user-profile-migrations && php artisan migrate'))
                    ->persistent()
                    ->send();
            } else {
                throw $e;
            }
        }
    }

    /**
     * Load the two-factor authentication setup data for the user.
     */
    private function loadSetupData(): void
    {
        $user = Auth::user();

        try {
            if (method_exists($user, 'twoFactorQrCodeSvg')) {
                $this->qrCodeSvg = $user->twoFactorQrCodeSvg();
            } else {
                throw new Exception('twoFactorQrCodeSvg method not found on user model');
            }

            if ($user->two_factor_secret) {
                $this->manualSetupKey = Fortify::currentEncrypter()->decrypt($user->two_factor_secret);
            } else {
                throw new Exception('Two factor secret not found');
            }
        } catch (Exception) {
            $this->addError('setupData', __('filament-user-profile::messages.Failed to fetch setup data.'));

            $this->qrCodeSvg = '';
            $this->manualSetupKey = '';

            Notification::make()
                ->danger()
                ->title(__('filament-user-profile::messages.Error'))
                ->body(__('filament-user-profile::messages.Failed to load two-factor authentication setup data. Please try again.'))
                ->send();
        }
    }

    /**
     * Show the two-factor verification step if necessary.
     */
    public function showVerificationIfNecessary(): void
    {
        if ($this->requiresConfirmation) {
            $this->showVerificationStep = true;

            $this->resetErrorBag();

            return;
        }

        $this->closeModal();
    }

    /**
     * Confirm two-factor authentication for the user.
     */
    public function confirmTwoFactor(ConfirmTwoFactorAuthentication $confirmTwoFactorAuthentication): void
    {
        $this->validate();

        $user = Auth::user();

        // Confirming again would show the recovery codes without the password.
        abort_if($this->checkTwoFactorEnabled($user), Response::HTTP_FORBIDDEN);

        $error = app(FortifyTwoFactor::class)->throttle($user, function () use ($confirmTwoFactorAuthentication, $user): bool {
            try {
                $confirmTwoFactorAuthentication($user, $this->code);

                return true;
            } catch (ValidationException) {
                return false;
            }
        }, 'code_invalid');

        try {
            throw_if($error !== null, ValidationException::withMessages(['code' => $error]));

            $this->closeModal();

            $this->twoFactorEnabled = true;
            $this->revealRecoveryCodes();

            Notification::make()
                ->success()
                ->title(__('filament-user-profile::messages.Two-Factor Authentication Enabled'))
                ->body(__('filament-user-profile::messages.Two-factor authentication has been successfully enabled for your account.'))
                ->send();
        } catch (ValidationException $exception) {
            $this->addError('code', $exception->validator->errors()->first('code'));

            Notification::make()
                ->danger()
                ->title(__('filament-user-profile::messages.Verification Failed'))
                ->body(__('filament-user-profile::messages.The verification code you entered is invalid. Please try again.'))
                ->send();
        }
    }

    /**
     * Reset two-factor verification state.
     */
    public function resetVerification(): void
    {
        $this->code = '';
        $this->showVerificationStep = false;

        $this->resetErrorBag();
    }

    public function disableTwoFactorAction(): Action
    {
        return $this->confirmedAction('disableTwoFactor')
            ->label(__('filament-user-profile::messages.Disable 2FA'))
            ->icon('heroicon-o-shield-exclamation')
            ->color('danger')
            ->modalDescription(__('filament-user-profile::auth.two_factor.disable_description'))
            ->action(function (DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void {
                $disableTwoFactorAuthentication(Auth::user());

                $this->twoFactorEnabled = false;
                $this->recoveryCodes = [];

                Notification::make()
                    ->success()
                    ->title(__('filament-user-profile::messages.Two-Factor Authentication Disabled'))
                    ->body(__('filament-user-profile::messages.Two-factor authentication has been successfully disabled for your account.'))
                    ->send();
            });
    }

    public function showRecoveryCodesAction(): Action
    {
        return $this->confirmedAction('showRecoveryCodes')
            ->label(__('filament-user-profile::messages.View Recovery Codes'))
            ->icon('heroicon-o-eye')
            ->modalDescription(__('filament-user-profile::auth.two_factor.confirm_description'))
            ->action(fn () => $this->revealRecoveryCodes());
    }

    public function regenerateRecoveryCodesAction(): Action
    {
        return $this->confirmedAction('regenerateRecoveryCodes')
            ->label(__('filament-user-profile::messages.Regenerate Codes'))
            ->icon('heroicon-o-arrow-path')
            ->color('gray')
            ->modalDescription(__('filament-user-profile::auth.two_factor.regenerate_description'))
            ->action(function (GenerateNewRecoveryCodes $generateNewRecoveryCodes): void {
                $generateNewRecoveryCodes(Auth::user());

                $this->revealRecoveryCodes();

                Notification::make()
                    ->success()
                    ->title(__('filament-user-profile::messages.Recovery Codes Regenerated'))
                    ->body(__('filament-user-profile::messages.New recovery codes have been generated. Please save them in a secure location.'))
                    ->send();
            });
    }

    public function hideRecoveryCodes(): void
    {
        $this->recoveryCodes = [];
    }

    /**
     * An open session alone must not weaken the account: the user confirms with their password, or, without one
     * (emailed code or OAuth only), with a code.
     */
    private function confirmedAction(string $name): Action
    {
        return Action::make($name)
            ->visible(fn (): bool => $this->checkTwoFactorEnabled(Auth::user()))
            ->modalWidth(Width::Medium)
            ->schema(fn (): array => [$this->confirmationComponent(Auth::user())]);
    }

    private function confirmationComponent(Authenticatable $user): TextInput
    {
        $twoFactor = app(FortifyTwoFactor::class);

        if (filled($user->getAuthPassword())) {
            return TextInput::make('password')
                ->label(__('filament-user-profile::auth.two_factor.confirm_password'))
                ->password()
                ->autocomplete('current-password')
                ->required()
                ->rule(fn (): Closure => $twoFactor->rule(
                    $user,
                    fn (Authenticatable $user, string $password): bool => Hash::check($password, $user->getAuthPassword()),
                    'password_invalid',
                ));
        }

        return TextInput::make('code')
            ->label(__('filament-user-profile::auth.two_factor.confirm_code'))
            ->autocomplete('one-time-code')
            ->required()
            ->rule(fn (): Closure => $twoFactor->codeOrRecoveryCodeRule($user));
    }

    /**
     * Close the two-factor authentication modal.
     */
    public function closeModal(): void
    {
        $this->code = '';
        $this->showModal = false;
        $this->showVerificationStep = false;

        // Reset locked properties manually (can't use reset() on locked properties)
        $this->qrCodeSvg = '';
        $this->manualSetupKey = '';

        $this->resetErrorBag();

        if ($this->setupWithoutConfirmation) {
            $this->setupWithoutConfirmation = false;
            $this->twoFactorEnabled = $this->checkTwoFactorEnabled(Auth::user());

            if ($this->twoFactorEnabled) {
                $this->revealRecoveryCodes();
            }
        }
    }

    /**
     * Get the current modal configuration state.
     */
    public function getModalConfigProperty(): array
    {
        if ($this->twoFactorEnabled) {
            return [
                'title' => __('filament-user-profile::messages.Two-Factor Authentication Enabled'),
                'description' => __('filament-user-profile::messages.Two-factor authentication is now enabled. Scan the QR code or enter the setup key in your authenticator app.'),
                'buttonText' => __('filament-user-profile::messages.Close'),
            ];
        }

        if ($this->showVerificationStep) {
            return [
                'title' => __('filament-user-profile::messages.Verify Authentication Code'),
                'description' => __('filament-user-profile::messages.Enter the 6-digit code from your authenticator app.'),
                'buttonText' => __('filament-user-profile::messages.Continue'),
            ];
        }

        return [
            'title' => __('filament-user-profile::messages.Enable Two-Factor Authentication'),
            'description' => __('filament-user-profile::messages.To finish enabling two-factor authentication, scan the QR code or enter the setup key in your authenticator app.'),
            'buttonText' => __('filament-user-profile::messages.Continue'),
        ];
    }

    private function revealRecoveryCodes(): void
    {
        $this->recoveryCodes = app(FortifyTwoFactor::class)->recoveryCodes(Auth::user());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                // No form components needed - using custom view
            ]);
    }

    public function submit(): void
    {
        // Not used - actions are handled via wire:click
    }

    // Navigation is enabled for the settings panel
}
