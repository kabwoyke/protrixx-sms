<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Platform\Models\Tenant;
use App\Domain\Platform\Rules\SchoolSlug;
use App\Support\Tenancy\Tenancy;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Decides which school a web request is for, from the host name alone:
 *
 *   {slug}.{central domain}  -> that school (404 if unknown, 403 page if suspended)
 *   anything else            -> no tenant (marketing page, Protrixx console)
 *
 * It must run BEFORE route-model binding, because bound models are read through tenant scopes
 * that fail closed when no tenant is set (see bootstrap/app.php, prependToPriorityList). It
 * covers Livewire's shared update endpoint too, because it is in the web group.
 */
final class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $slug = $this->slugFromHost($request->getHost());

        if ($slug === null) {
            return $next($request);
        }

        $tenant = Tenant::query()->where('slug', $slug)->first();

        if ($tenant === null) {
            abort(404);
        }

        if (! $tenant->isActive()) {
            return response()->view('errors.school-suspended', ['schoolName' => $tenant->name], 403);
        }

        // The {school} host parameter only selects the route group; handlers never need it.
        $request->route()?->forgetParameter('school');
        URL::defaults(['school' => $tenant->slug]);
        $request->attributes->set('tenant', $tenant);

        return Tenancy::run($tenant->id, fn (): Response => $next($request));
    }

    private function slugFromHost(string $host): ?string
    {
        $central = strtolower((string) config('protrixx.central_domain'));
        $host = strtolower($host);
        $suffix = '.'.$central;

        if ($host === $central || ! str_ends_with($host, $suffix)) {
            return null;
        }

        $label = substr($host, 0, -strlen($suffix));

        // A school host is exactly one valid label. a.b.central or a reserved name is not a school.
        if (! SchoolSlug::isValid($label)) {
            abort(404);
        }

        return $label;
    }
}
