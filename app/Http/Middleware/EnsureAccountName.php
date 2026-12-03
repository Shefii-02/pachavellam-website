<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountName
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check() || $request->is('account-settings*') || $request->is('auth/google*')) {
            return $next($request);
        }

        if (trim((string) auth()->user()->name) !== '') {
            return $next($request);
        }

        // just signed in after removing a device: let the first page open (see DeviceController::release)
        if ($request->session()->pull('skip_account_name_once')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Please add your full name before continuing.',
                'redirect' => route('account-settings'),
            ], 409);
        }

        if ($request->isMethod('GET') && !$request->is('sign-in', 'sign-up')) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return redirect()->route('account-settings');
    }
}
