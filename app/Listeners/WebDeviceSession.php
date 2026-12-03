<?php

namespace App\Listeners;

use App\Services\DeviceSessions;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

/** Website sign in / sign out -> the device list. Over the limit: the sign in is undone and the person is asked which device to remove. */
class WebDeviceSession
{
    public function __construct(private DeviceSessions $devices)
    {
    }

    public function login(Login $event): void
    {
        if ($event->guard !== 'web' || !request()->hasSession()) {
            return;
        }
        $user = $event->user;
        $request = request();
        \App\Support\LoginDebug::log('3a login listener: Login event', ['user' => $user->id, 'exempt' => $this->devices->exempt($user), 'over_limit' => $this->devices->overLimit($user)]);
        // staff, and staff impersonating a student, are never limited or counted
        if ($this->devices->exempt($user) || $request->session()->has('impersonator_id') || $request->session()->has('impersonating')) {
            return;
        }
        if ($this->devices->overLimit($user) && !$this->devices->blocks()) {
            // warning only: the person signs in; the page shows a note to remove devices they no longer use
            $request->session()->put('device_warning', 'Your account is signed in on more devices than allowed (' . $this->devices->limit($user) . '). Please sign out of devices you no longer use.');
        } elseif ($this->devices->overLimit($user)) {
            \Illuminate\Support\Facades\Log::warning('login-debug: device limit reached, sign in undone', ['user' => $user->id, 'path' => $request->path()]);
            $ticket = $this->devices->ticket($user);
            $remember = $request->hasCookie(\Illuminate\Support\Facades\Auth::guard('web')->getRecallerName());
            \Illuminate\Support\Facades\Auth::guard('web')->logout();
            $request->session()->flush();
            $request->session()->put('device_limit_ticket', $ticket);
            $request->session()->put('device_limit_remember', $remember);

            return;
        }
        $request->session()->put('device_sid', $this->devices->open($user, $request, 'web')->sid);
        \App\Support\LoginDebug::log('3b login listener: device opened', ['user' => $user->id, 'device_sid' => $request->session()->get('device_sid')]);
    }

    public function logout(Logout $event): void
    {
        if ($event->guard === 'web' && request()->hasSession()) {
            $this->devices->revokeSid(request()->session()->get('device_sid'), 'logout');
        }
    }
}
