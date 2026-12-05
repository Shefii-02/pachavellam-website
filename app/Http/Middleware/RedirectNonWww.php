<?php

namespace App\Http\Middleware;

use Closure;

/** pachavellam.com (apex) -> https://www.pachavellam.com, same path and query. Only the apex host matches, so it can never redirect to itself. */
class RedirectNonWww
{
    private const APEX = 'pachavellam.com';

    public function handle($request, Closure $next)
    {
        // pages only: the mobile app (api), internal calls and the health check keep working on any host
        if (strcasecmp($request->getHost(), self::APEX) !== 0 || ! $request->isMethodSafe() || $request->is('api/*', 'internal/*', 'up')) {
            return $next($request);
        }

        return redirect()->to('https://www.' . self::APEX . $request->getRequestUri(), 301);
    }
}
