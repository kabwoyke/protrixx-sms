<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Auth;

use App\Domain\Identity\Actions\ResetPassword as ResetPasswordAction;
use App\Domain\Identity\Support\PasswordRules;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Landing page of the emailed reset link. */
#[Layout('layouts.app')]
class ResetPassword extends Component
{
    #[Locked]
    public string $token = '';

    #[Url]
    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(string $token): void
    {
        $this->token = $token;
    }

    public function save(ResetPasswordAction $reset): void
    {
        $this->validate([
            'email' => ['required', 'email', 'max:254'],
            'password' => [...PasswordRules::new(), 'confirmed'],
        ]);

        if (! $reset->withEmailToken($this->email, $this->token, $this->password)) {
            $this->addError('email', __('ui.forgot.invalid'));

            return;
        }

        session()->flash('status', __('ui.forgot.done'));
        $this->redirectRoute('login', navigate: false);
    }

    public function render(): View
    {
        return view('livewire.tenant.auth.reset-password')->title(__('ui.forgot.title'));
    }
}
