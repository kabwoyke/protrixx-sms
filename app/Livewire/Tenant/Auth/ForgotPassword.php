<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Auth;

use App\Domain\Identity\Actions\RequestPasswordReset;
use App\Domain\Identity\Actions\ResetPassword;
use App\Domain\Identity\Exceptions\TooManyAttempts;
use App\Domain\Identity\Support\LoginIdentifier;
use App\Domain\Identity\Support\PasswordRules;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Asks for a reset by email (a link) or phone (a code). The answer is always the same whether or
 * not the account exists, so this page cannot be used to find out who belongs to the school.
 */
#[Layout('layouts.app')]
class ForgotPassword extends Component
{
    public string $identifier = '';

    /** '' before sending, then 'email' or 'phone' (from what was typed, not from the account). */
    public string $sent = '';

    public string $code = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function send(RequestPasswordReset $request): void
    {
        $this->validate(['identifier' => ['required', 'string', 'max:254']]);

        try {
            $request->handle($this->identifier);
        } catch (TooManyAttempts) {
            // Same answer as success on purpose: a different message would reveal membership.
        }

        $parsed = LoginIdentifier::parse($this->identifier);
        $this->sent = $parsed?->isPhone() ? 'phone' : 'email';
    }

    public function resetWithCode(ResetPassword $reset): void
    {
        $this->validate([
            'code' => ['required', 'string', 'max:32'],
            'password' => [...PasswordRules::new(), 'confirmed'],
        ]);

        if (! $reset->withSmsCode($this->identifier, $this->code, $this->password)) {
            $this->addError('code', __('ui.forgot.invalid'));

            return;
        }

        session()->flash('status', __('ui.forgot.done'));
        $this->redirectRoute('login', navigate: false);
    }

    public function render(): View
    {
        return view('livewire.tenant.auth.forgot-password')->title(__('ui.forgot.title'));
    }
}
