<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;

/**
 * Step-by-step trace of the sign in flow (OTP send / verify / login / redirect / next request).
 * Off unless LOGIN_DEBUG=true. Writes storage/logs/login-debug.log. Never pass OTPs, passwords or API keys in $context.
 */
class LoginDebug
{
    public static function on(): bool
    {
        return (bool) config('app.login_debug', false);
    }

    public static function log(string $step, array $context = []): void
    {
        if (!self::on()) {
            return;
        }
        try {
            $request = request();
            $context += [
                'path' => $request->path(),
                'host' => $request->getHost(),
                'sess' => $request->hasSession() ? substr($request->session()->getId(), 0, 8) : null,
                'auth' => auth()->check() ? auth()->id() : null,
            ];
            Log::build(['driver' => 'single', 'path' => storage_path('logs/login-debug.log')])->info($step, $context);
        } catch (\Throwable $e) {
            // tracing must never break a sign in
        }
    }
}
