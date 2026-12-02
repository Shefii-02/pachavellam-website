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

        try {
            $googleUser = Socialite::driver('google')->stateless()->user();

            // Prefer the provider ID so duplicate email values can never log into the wrong account.
            $account = User::where('google_id', $googleUser->id)->first();

            if (!$account) {
                $emailMatches = User::where('email', mb_strtolower((string) $googleUser->email))->get();
                if ($emailMatches->count() === 1) {
                    $account = $emailMatches->first();
                    $account->google_id = $googleUser->id;
                    $account->save();
                }
            }

            if ($account) {
                Auth::login($account, true);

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
            $account->email = mb_strtolower((string) $googleUser->email);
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
