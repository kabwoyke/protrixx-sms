<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Auth;

use App\Domain\Identity\Actions\AuthenticateUser;
use App\Domain\Identity\Actions\VerifyTwoFactorChallenge;
use App\Domain\Identity\Exceptions\TooManyAttempts;
use App\Domain\Identity\Services\TwoFactor;
use App\Domain\Identity\Support\SchoolMembers;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Sign in to a school with email or phone plus password, then a code if two-step verification is
 * on. Which account is waiting for its code lives in the server session, never on the page.
 */
#[Layout('layouts.app')]
class Login extends Component
{
    private const PENDING_KEY = 'login.pending';

    private const PENDING_MINUTES = 5;

    public string $identifier = '';

    public string $password = '';

    public string $code = '';

    public bool $awaitingCode = false;

    public function mount(): void
    {
        if (Auth::check()) {
            $this->redirectRoute('tenant.home', navigate: false);
        }
    }

    public function submit(AuthenticateUser $authenticate, TwoFactor $twoFactor): void
    {
        $this->validate([
            'identifier' => ['required', 'string', 'max:254'],
            'password' => ['required', 'string', 'max:1024'],
        ]);

        try {
            $user = $authenticate->handle($this->identifier, $this->password, request()->ip());
        } catch (TooManyAttempts $e) {
            $this->addError('identifier', __('ui.auth.locked', ['minutes' => max(1, (int) ceil($e->retryAfterSeconds / 60))]));
            $this->password = '';

            return;
        }

        if ($user === null) {
            $this->addError('identifier', __('ui.auth.failed'));
            $this->password = '';

            return;
        }

        if ($twoFactor->isEnabled($user)) {
            session()->put(self::PENDING_KEY, ['user' => $user->id, 'expires' => now()->addMinutes(self::PENDING_MINUTES)->getTimestamp()]);
            $this->awaitingCode = true;
            $this->password = '';

            return;
        }

        $this->signIn($user);
    }

    public function verifyCode(VerifyTwoFactorChallenge $challenge): void
    {
        $this->validate(['code' => ['required', 'string', 'max:32']]);

        $pending = session()->get(self::PENDING_KEY);
        $user = is_array($pending) && is_string($pending['user'] ?? null) && ($pending['expires'] ?? 0) > now()->getTimestamp()
            ? User::query()->whereKey($pending['user'])->first()
            : null;

        if ($user === null || ! SchoolMembers::isActiveMember($user)) {
            session()->forget(self::PENDING_KEY);
            $this->reset('awaitingCode', 'code', 'identifier');
            $this->addError('identifier', __('ui.auth.code_expired'));

            return;
        }

        try {
            $ok = $challenge->handle($user, $this->code);
        } catch (TooManyAttempts $e) {
            session()->forget(self::PENDING_KEY);
            $this->reset('awaitingCode', 'code');
            $this->addError('identifier', __('ui.auth.locked', ['minutes' => max(1, (int) ceil($e->retryAfterSeconds / 60))]));

            return;
        }

        if (! $ok) {
            $this->code = '';
            $this->addError('code', __('ui.auth.code_invalid'));

            return;
        }

        $this->signIn($user);
    }

    public function cancel(): void
    {
        session()->forget(self::PENDING_KEY);
        $this->reset('awaitingCode', 'code', 'password');
    }

    public function render(): View
    {
        return view('livewire.tenant.auth.login')->title(__('ui.auth.title'));
    }

    private function signIn(User $user): void
    {
        Auth::guard('web')->login($user);
        session()->regenerate();
        session()->forget(self::PENDING_KEY);

        // A full page load, so the page gets the new session's CSRF token.
        $this->redirectIntended(route('tenant.home'), navigate: false);
    }
}
