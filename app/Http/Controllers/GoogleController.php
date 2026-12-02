<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use Laravel\Socialite\Facades\Socialite;

use Exception;

use App\Models\User;
use App\Services\AccountConflictResolver;

use Illuminate\Support\Facades\Auth;

use Storage;
use Hash;
use Carbon\Carbon;

use Illuminate\Support\Str;

class GoogleController extends Controller

{

    /**

     * Create a new controller instance.

     *

     * @return void

     */

    public function redirectToGoogle()

    {

        return Socialite::driver('google')->redirect();

    }

          

    /**

     * Create a new controller instance.

     *

     * @return void

     */

    public function handleGoogleCallback(Request $request)

    {

        date_default_timezone_set('Asia/Kolkata');
        
        try {
 
            $user = Socialite::driver('google')->stateless()->user();

            if ($pendingResolution = $request->session()->get('account_conflict_resolution')) {
                return $this->resolveAccountConflict($request, $user, $pendingResolution);
            }

            $finduser = User::where('google_id', $user->id)->orwhere('email',$user->email)->first();
            if($finduser){
                Auth::login($finduser,true);

                // $ret =  User::where('id',auth()->user()->id)->first();
            
                if(!$finduser->mobile || trim((string) $finduser->name) === ''){
                      return redirect()->route('account-settings');
                }
                else
                {
                    return redirect()->intended('/');
                    //   return redirect('/');
                }

            //   return redirect()->back();
         

            }else{

                $contents = file_get_contents($user->avatar);
                $name = Str::random(40).'.png';
                
                Storage::put("/public/users/".$name, $contents);

                $newUser = new User;
                $newUser->email = $user->email;
                $newUser->name = $user->name;
                $newUser->google_id= $user->id;
                $newUser->password = Hash::make('123456dummy');
                $newUser->image = $name;
                $newUser->type  = "Student";
                $newUser->reffer_type  = "Telegram";
                $newUser->reffered_to  = "ASIFT";
                $newUser->email_verified_at = Carbon::now();
                $newUser->save();

                Auth::login($newUser,true);

                if (!$newUser->mobile || trim((string) $newUser->name) === '') {
                    return redirect()->route('account-settings');
                }

                 return redirect()->intended('/kpsc/register');

            }

        

        } catch (Exception $e) {
            report($e);
            if ($request->session()->has('account_conflict_resolution')) {
                $pending = $request->session()->pull('account_conflict_resolution');
                return $this->accountConflictError($request, $pending, 'Google sign-in could not be completed. Please try again.');
            }

            return redirect('/sign-in')->withErrors(['google' => 'Google sign-in could not be completed. Please try again.']);

        }

    }

    private function resolveAccountConflict(Request $request, $googleUser, array $pending)
    {
        $googleEmail = mb_strtolower(trim((string) $googleUser->getEmail()));
        if (!$googleEmail || $googleEmail !== $pending['email']) {
            $request->session()->forget('account_conflict_resolution');
            return $this->accountConflictError($request, $pending, 'Sign in with Google using the email address shown in the account conflict.');
        }

        $temporary = User::find($pending['temporary_user_id'] ?? 0);
        $existing = User::find($pending['existing_user_id'] ?? 0);
        if (!$temporary || !$existing || $temporary->id === $existing->id || $temporary->type !== 'Student' || $existing->type !== 'Student' || mb_strtolower((string) $existing->email) !== $googleEmail) {
            $request->session()->forget('account_conflict_resolution');
            return $this->accountConflictError($request, $pending, 'We could not find both accounts. Please sign in again and try once more.');
        }

        if ($existing->google_id && (string) $existing->google_id !== (string) $googleUser->getId()) {
            $request->session()->forget('account_conflict_resolution');
            return $this->accountConflictError($request, $pending, 'This email is linked to a different Google account. Please use the Google account linked to the existing profile.');
        }

        try {
            $resolver = app(AccountConflictResolver::class);
            if ($pending['resolution'] === 'continue_old') {
                $resolvedUser = $resolver->continueWithExisting($existing, $temporary, $pending['name'], (string) $googleUser->getId());
            } elseif ($pending['resolution'] === 'start_fresh') {
                $resolvedUser = $resolver->startFresh($existing, $temporary, $pending['email'], $pending['name'], (string) $googleUser->getId());
            } else {
                $request->session()->forget('account_conflict_resolution');
                return $this->accountConflictError($request, $pending, 'Please choose one of the account options and try again.');
            }

            Auth::login($resolvedUser, true);
            $request->session()->forget('account_conflict_resolution');
            $request->session()->regenerate();

            return redirect('/');
        } catch (Exception $e) {
            report($e);
            $request->session()->forget('account_conflict_resolution');
            return $this->accountConflictError($request, $pending, 'We could not finish the account update. No account changes were saved; please try again.');
        }
    }

    private function accountConflictError(Request $request, array $pending, string $message)
    {
        $existing = User::find($pending['existing_user_id'] ?? 0);
        $digits = preg_replace('/\\D+/', '', (string) ($existing?->mobile ?? ''));
        $maskedMobile = !$digits
            ? 'Not available'
            : (strlen($digits) > 6 ? substr($digits, 0, 2) . str_repeat('•', strlen($digits) - 6) . substr($digits, -4) : str_repeat('•', strlen($digits)));

        return redirect('/account-settings')
            ->withInput(['name' => $pending['name'] ?? '', 'email' => $pending['email'] ?? ''])
            ->withErrors(['email' => $message])
            ->with('email_conflict', [
                'email' => $pending['email'] ?? '',
                'name' => $existing?->name ?: 'Pachavellam user',
                'mobile' => $maskedMobile,
            ]);
    }

}
