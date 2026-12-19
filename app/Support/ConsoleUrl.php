<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;

/** Absolute URL of the Protrixx console on the central domain, keeping the scheme and port of the request. */
final class ConsoleUrl
{
    public static function for(Request $request, string $path = '/console'): string
    {
        $port = $request->getPort();
        $default = $request->isSecure() ? 443 : 80;

        return $request->getScheme().'://'.config('protrixx.central_domain').($port === $default ? '' : ':'.$port).$path;
    }
}
