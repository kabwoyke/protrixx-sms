<?php

declare(strict_types=1);

namespace App\Livewire\Platform\Console;

use App\Domain\Identity\Exceptions\TooManyAttempts;
use App\Domain\Platform\Models\PlatformAdmin;
use App\Domain\Platform\Services\ConsoleSignIn;
use App\Domain\Platform\Services\PlatformTwoFactor;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Stage two. An enrolled admin types a code (or a recovery code). One who is not yet enrolled sets
 * up the authenticator first; there is no way past this page without it.
 */
#[Layout('layouts.console')]
class TwoFactor extends Component
{
    public string $code = '';

    /** @var list<string> */
    public array $recoveryCodes = [];

    public function mount(ConsoleSignIn $signIn, PlatformTwoFactor $twoFactor): void
    {
        $admin = $signIn->pendingAdmin();

        if ($admin === null) {
            $this->redirectRoute('console.login');

            return;
        }

        if (! $admin->hasTwoFactor() && $admin->two_factor_secret === null) {
            $twoFactor->begin($admin);
        }
    }

    public function verify(ConsoleSignIn $signIn): void
    {
        $this->validate(['code' => ['required', 'string', 'max:32']]);
        $admin = $this->pending($signIn);

        if ($admin === null) {
            return;
        }

        try {
            if ($admin->hasTwoFactor()) {
                $ok = $signIn->completeWithCode($admin, $this->code, request()->ip());
            } else {
                $codes = $signIn->completeEnrolment($admin, $this->code, request()->ip());
                $ok = $codes !== null;

                if ($codes !== null) {
                    // The admin is signed in now; show the recovery codes once before moving on.
                    $this->recoveryCodes = $codes;
                    $this->code = '';

                    return;
                }
            }
        } catch (TooManyAttempts $e) {
            $this->addError('code', __('ui.auth.locked', ['minutes' => max(1, (int) ceil($e->retryAfterSeconds / 60))]));
            $this->code = '';

            return;
        }

        if (! $ok) {
            $this->addError('code', __('ui.auth.code_invalid'));
            $this->code = '';

            return;
        }

        $this->redirectRoute('console.dashboard');
    }

    public function continue(): void
    {
        $this->recoveryCodes = [];
        $this->redirectRoute('console.dashboard');
    }

    public function render(ConsoleSignIn $signIn, PlatformTwoFactor $twoFactor): View
    {
        $admin = $signIn->pendingAdmin();
        $enrolment = $this->recoveryCodes === [] && $admin !== null && ! $admin->hasTwoFactor() ? $twoFactor->display($admin) : null;

        return view('livewire.platform.console.two-factor', [
            'enrolling' => $admin !== null && ! $admin->hasTwoFactor() && $this->recoveryCodes === [],
            'enrolment' => $enrolment,
        ])->title(__('ui.console.two_factor.title'));
    }

    private function pending(ConsoleSignIn $signIn): ?PlatformAdmin
    {
        $admin = $signIn->pendingAdmin();

        if ($admin === null) {
            $this->redirectRoute('console.login');
        }

        return $admin;
    }
}
