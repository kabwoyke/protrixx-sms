<?php

declare(strict_types=1);

namespace App\Livewire\Platform\Console;

use App\Domain\Identity\Exceptions\TooManyAttempts;
use App\Domain\Platform\Services\ConsoleSignIn;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Stage one of console sign-in: email and password. The second step is the authenticator code. */
#[Layout('layouts.console')]
class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public function mount(): void
    {
        if (Auth::guard('platform')->check()) {
            $this->redirectRoute('console.dashboard');
        }
    }

    public function submit(ConsoleSignIn $signIn): void
    {
        $this->validate(['email' => ['required', 'string', 'max:254'], 'password' => ['required', 'string', 'max:1024']]);

        try {
            $ok = $signIn->checkPassword($this->email, $this->password, request()->ip());
        } catch (TooManyAttempts $e) {
            $this->addError('email', __('ui.auth.locked', ['minutes' => max(1, (int) ceil($e->retryAfterSeconds / 60))]));
            $this->password = '';

            return;
        }

        $this->password = '';

        if (! $ok) {
            $this->addError('email', __('ui.auth.failed'));

            return;
        }

        $this->redirectRoute('console.two-factor');
    }

    public function render(): View
    {
        return view('livewire.platform.console.login')->title(__('ui.console.login.title'));
    }
}
