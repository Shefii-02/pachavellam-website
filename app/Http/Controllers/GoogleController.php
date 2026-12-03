<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Exception;
use Hash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Storage;

class GoogleController extends Controller
{
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback(Request $request)
    {
        date_default_timezone_set('Asia/Kolkata');

        // no `code`: the person cancelled at Google, refreshed / went back on this page, or opened it directly. Nothing to exchange.
        if (!$request->filled('code')) {
            return redirect('/sign-in')->withErrors(['google' => $request->filled('error') ? 'Google sign-in was cancelled.' : 'Google sign-in did not finish. Please try again.']);
        }

        try {
            $googleUser = Socialite::driver('google')->stateless()->user();

            // Prefer the provider ID so duplicate email values can never log into the wrong account.
            $account = User::where('google_id', $googleUser->id)->first();

            if (!$account) {
                $email = mb_strtolower(trim((string) $googleUser->email));
                $account = User::whereRaw('LOWER(email) = ?', [$email])
                    ->where(fn ($query) => $query->whereNull('google_id')->orWhere('google_id', ''))
                    ->orderByRaw("CASE WHEN mobile IS NOT NULL AND TRIM(mobile) <> '' THEN 0 ELSE 1 END")
                    ->orderBy('id')
                    ->first();

                if ($account) {
                    $account->google_id = $googleUser->id;
                    $account->save();
                }
            }

            \App\Support\LoginDebug::log('G1 google callback: account lookup', ['found' => (bool) $account, 'user' => $account?->id]);
            if ($account) {
                Auth::login($account, true);
                \App\Support\LoginDebug::log('G2 google callback: after Auth::login', ['auth_now' => Auth::check(), 'device_sid' => request()->session()->get('device_sid'), 'limit_ticket' => request()->session()->has('device_limit_ticket')]);

                if (request()->session()->has('device_limit_ticket')) {
                    return redirect('devices/limit');   // over the device limit: choose a device to sign out
                }

                if (!$account->mobile || trim((string) $account->name) === '') {
                    return redirect()->route('account-settings');
                }

                return redirect()->intended('/');
            }

            $imageName = Str::random(40) . '.png';
            if ($googleUser->avatar) {
                try {
                    Storage::put('/public/users/' . $imageName, file_get_contents($googleUser->avatar));
                } catch (Exception $e) {
                    report($e);
                    $imageName = null;
                }
            }

            $account = new User();
            $account->email = mb_strtolower(trim((string) $googleUser->email));
            $account->name = $googleUser->name;
            $account->google_id = $googleUser->id;
            $account->password = Hash::make('123456dummy');
            $account->image = $imageName;
            $account->type = 'Student';
            $account->reffer_type = 'Telegram';
            $account->reffered_to = 'ASIFT';
            $account->email_verified_at = Carbon::now();
            $account->save();

            Auth::login($account, true);

            if (!$account->mobile || trim((string) $account->name) === '') {
                return redirect()->route('account-settings');
            }

            return redirect()->intended('/kpsc/register');
        } catch (Exception $e) {
            report($e);
            return redirect('/sign-in')->withErrors(['google' => 'Google sign-in could not be completed. Please try again.']);
        }
    }
}
