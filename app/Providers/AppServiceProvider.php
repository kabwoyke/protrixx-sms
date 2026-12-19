<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Access\Models\Role;
use App\Domain\Access\Policies\RolePolicy;
use App\Domain\Audit\Listeners\AuditAuthEvents;
use App\Domain\Identity\Contracts\SmsGateway;
use App\Domain\Identity\Events\LoginFailed;
use App\Domain\Identity\Events\LoginLockedOut;
use App\Domain\Identity\Events\LoginSucceeded;
use App\Domain\Identity\Models\PersonalAccessToken;
use App\Domain\Identity\Services\FakeSmsGateway;
use App\Domain\Identity\Services\UnconfiguredSmsGateway;
use App\Domain\Platform\Models\Tenant;
use App\Http\Middleware\EnsureConsoleAccess;
use App\Support\Tenancy\Tenancy;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Dev and test never send a real SMS. Production has no provider until one is chosen.
        $this->app->bind(
            SmsGateway::class,
            fn (): SmsGateway => $this->app->isProduction() ? new UnconfiguredSmsGateway : new FakeSmsGateway,
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // N+1 queries fail tests instead of reaching production.
        Model::preventLazyLoading(! $this->app->isProduction());

        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        Livewire::addPersistentMiddleware([EnsureConsoleAccess::class]);
        Gate::policy(Role::class, RolePolicy::class);

        // Roles belong to a school, so loaded permissions must never outlive a change of school.
        Tenancy::onChange('permissions', function (): void {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        });

        Event::listen(LoginSucceeded::class, [AuditAuthEvents::class, 'succeeded']);
        Event::listen(LoginFailed::class, [AuditAuthEvents::class, 'failed']);
        Event::listen(LoginLockedOut::class, [AuditAuthEvents::class, 'lockedOut']);

        // The emailed link points at the school the request was for, whatever is running (a request,
        // a queued job or a command), so it never depends on per-request URL defaults.
        ResetPasswordNotification::createUrlUsing(fn (mixed $user, string $token): string => route('password.reset', [
            'school' => Tenant::current()->slug,
            'token' => $token,
            'email' => $user instanceof CanResetPassword ? $user->getEmailForPasswordReset() : '',
        ]));
    }
}
