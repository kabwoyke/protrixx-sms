<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Account;

use App\Domain\Identity\Actions\ChangePassword;
use App\Domain\Identity\Actions\VerifyTwoFactorChallenge;
use App\Domain\Identity\Exceptions\TooManyAttempts;
use App\Domain\Identity\Services\TwoFactor;
use App\Domain\Identity\Support\PasswordRules;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** The signed-in person's own security settings: password and two-step verification. */
#[Layout('layouts.app')]
class Security extends Component
{
    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $code = '';

    public string $confirm_password = '';

    /** Shown while enrolling; the secret is the person's own and is needed to type into an app. */
    #[Locked]
    public ?string $secret = null;

    /** @var list<string> shown once, right after enabling */
    public array $recoveryCodes = [];

    public bool $passwordChanged = false;

    public function changePassword(ChangePassword $change): void
    {
        $this->validate([
            'current_password' => ['required', 'string', 'max:1024'],
            'password' => [...PasswordRules::new(), 'confirmed', 'different:current_password'],
        ]);

        $user = Auth::guard('web')->user();
        abort_if($user === null, 403);

        if (! $this->passwordMatches($this->current_password)) {
            $this->addError('current_password', __('ui.account.security.wrong_password'));

            return;
        }

        $change->handle($user, $this->password, session()->getId());
        $this->reset('current_password', 'password', 'password_confirmation');
        $this->passwordChanged = true;
    }

    public function startTwoFactor(TwoFactor $twoFactor): void
    {
        $user = Auth::guard('web')->user();
        abort_if($user === null || $twoFactor->isEnabled($user), 403);

        $setup = $twoFactor->beginEnrolment($user);
        $this->secret = $setup['secret'];
        $this->recoveryCodes = [];
    }

    public function confirmTwoFactor(TwoFactor $twoFactor): void
    {
        $this->validate(['code' => ['required', 'string', 'size:6']]);

        $user = Auth::guard('web')->user();
        abort_if($user === null, 403);

        $codes = $twoFactor->confirmEnrolment($user, $this->code);

        if ($codes === null) {
            $this->addError('code', __('ui.auth.code_invalid'));

            return;
        }

        $this->recoveryCodes = $codes;
        $this->reset('code', 'secret');
    }

    public function acknowledgeRecoveryCodes(): void
    {
        $this->recoveryCodes = [];
    }

    public function disableTwoFactor(TwoFactor $twoFactor, VerifyTwoFactorChallenge $challenge): void
    {
        $this->validate(['confirm_password' => ['required', 'string', 'max:1024'], 'code' => ['required', 'string', 'max:32']]);

        $user = Auth::guard('web')->user();
        abort_if($user === null, 403);

        if (! $this->passwordMatches($this->confirm_password)) {
            $this->addError('confirm_password', __('ui.account.security.wrong_password'));

            return;
        }

        try {
            $ok = $challenge->handle($user, $this->code);
        } catch (TooManyAttempts $e) {
            $this->addError('code', __('ui.auth.locked', ['minutes' => max(1, (int) ceil($e->retryAfterSeconds / 60))]));

            return;
        }

        if (! $ok) {
            $this->addError('code', __('ui.auth.code_invalid'));

            return;
        }

        $twoFactor->disable($user);
        $this->reset('confirm_password', 'code');
    }

    public function render(TwoFactor $twoFactor): View
    {
        $user = Auth::guard('web')->user();
        abort_if($user === null, 403);

        return view('livewire.tenant.account.security', [
            'twoFactorEnabled' => $twoFactor->isEnabled($user),
            'qrSvg' => $this->secret === null ? null : $twoFactor->qrSvgFor($user, $this->secret),
        ])
            ->title(__('ui.account.security.title'));
    }

    private function passwordMatches(string $password): bool
    {
        $user = Auth::guard('web')->user();

        try {
            return $user !== null && Hash::check($password, $user->getAuthPassword());
        } catch (\RuntimeException) {
            return false;
        }
    }
}
