<?php

namespace App\Http\Middleware;

use App\Support\LoginDebug;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** LOGIN_DEBUG=true: one line before and after every sign in related request (is the person signed in, which cookie, where it redirects). */
class LoginDebugTrace
{
    private const PATHS = ['/', 'sign-in', 'sign-out', 'send-otp', 'verify-otp', 'account-settings*', 'auth/google*', 'devices*', 'my-account*'];

    public function handle(Request $request, Closure $next): Response
    {
        if (!LoginDebug::on() || !$request->is(...self::PATHS)) {
            return $next($request);
        }

        $cookie = config('session.cookie');
        LoginDebug::log('request in', [
            'method' => $request->method(),
            'has_session_cookie' => $request->hasCookie($cookie),
            'has_remember_cookie' => $request->hasCookie(auth()->guard('web')->getRecallerName()),
            'device_sid' => $request->session()->get('device_sid'),
            'has_limit_ticket' => $request->session()->has('device_limit_ticket'),
            'intended' => $request->session()->get('url.intended'),
        ]);

        $response = $next($request);

        LoginDebug::log('response out', [
            'status' => $response->getStatusCode(),
            'location' => $response->headers->get('Location'),
            'sets_cookies' => collect($response->headers->getCookies())->map(fn ($c) => $c->getName() . ($c->getValue() === '' || $c->getExpiresTime() < time() && $c->getExpiresTime() !== 0 ? '(cleared)' : ''))->all(),
        ]);

        return $response;
    }
}
