<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Hash;
use Carbon\Carbon;
use App\Services\OtpService;
// use Kreait\Firebase\Auth;
// use Kreait\Firebase\Exception\Auth\InvalidIdToken;

class MobileNumberController extends Controller
{
    // protected $firebaseAuth;

    // public function __construct(Auth $firebaseAuth)
    // {
    //     $this->firebaseAuth = $firebaseAuth;
    // }

    // public function sendOTP(Request $request)
    // {
    //     // Implement code to send OTP to the user's phone number or email
    //     // This will involve using the Firebase Authentication SDK
        
    //     // For example, you might want to use Firebase phone authentication:
    //     $phoneNumber = $request->input('phone_number');

    //     $verificationId = $this->firebaseAuth->sendSignInLinkToEmail($phoneNumber, null);

    //     return response()->json(['verificationId' => $verificationId]);
    // }

    // public function verifyOTP(Request $request)
    // {
    //     try {
    //         $verificationId = $request->input('verificationId');
    //         $code = $request->input('code');

    //         $firebaseAuth = $this->firebaseAuth->signInWithPhoneNumber($verificationId, $code);

    //         // Implement code to handle successful OTP verification (e.g., create user in Laravel)
            
    //         return response()->json(['message' => 'OTP verified successfully']);
    //     } catch (InvalidIdToken $e) {
    //         return response()->json(['error' => 'Invalid OTP'], 401);
    //     }
    // }
    
    public function sendOTP(Request $request, OtpService $otp)
    {
        $data = $request->validate([
            'country_code' => 'required|string|max:5',
            'mobile' => 'required|string|max:12',
        ]);

        $phone = $otp->normalize($data['country_code'], $data['mobile']);
        if (!$phone) {
            return response()->json(['status' => 'error', 'message' => 'Please enter a valid mobile number.'], 422);
        }

        \App\Support\LoginDebug::log('1 send-otp: sending', ['phone_tail' => substr($phone, -4)]);
        $result = $otp->send($phone);
        \App\Support\LoginDebug::log('1 send-otp: result', ['ok' => $result['ok'], 'http' => $result['status'], 'msg' => $result['message']]);

        return response()->json([
            'status' => $result['ok'] ? 'success' : 'error',
            'message' => $result['message'],
            'resends_left' => $result['resends_left'] ?? null,
            'retry_after' => $result['retry_after'] ?? 0,
        ], $result['status']);
    }

    public function verifyOTP(Request $request, OtpService $otp)
    {
        $data = $request->validate([
            'country_code' => 'required|string|max:5',
            'mobile' => 'required|string|max:12',
            'otp' => 'required|digits:6',
        ]);

        $phone = $otp->normalize($data['country_code'], $data['mobile']);
        if (!$phone) {
            return response()->json(['status' => 'error', 'message' => 'Please enter a valid mobile number.'], 422);
        }

        \App\Support\LoginDebug::log('2 verify-otp: checking code', ['phone_tail' => substr($phone, -4)]);
        $result = $otp->verify($phone, $data['otp']);
        \App\Support\LoginDebug::log('2 verify-otp: code result', ['ok' => $result['ok'], 'http' => $result['status'], 'msg' => $result['message']]);
        if (!$result['ok']) {
            return response()->json(['status' => 'error', 'message' => $result['message']], $result['status']);
        }

        [$user, $isNew] = $otp->findOrCreateUser($phone, $data['country_code']);
        \App\Support\LoginDebug::log('3 verify-otp: user found', ['user' => $user->id, 'is_new' => $isNew, 'type' => $user->type, 'has_name' => trim((string) $user->name) !== '', 'has_mobile' => (bool) $user->mobile]);
        auth()->login($user, true);
        \App\Support\LoginDebug::log('4 verify-otp: after auth()->login', ['auth_now' => auth()->check(), 'device_sid' => $request->session()->get('device_sid'), 'limit_ticket' => $request->session()->has('device_limit_ticket')]);
        $request->session()->regenerate();
        \App\Support\LoginDebug::log('5 verify-otp: after session regenerate', ['auth_now' => auth()->check(), 'device_sid' => $request->session()->get('device_sid')]);

        if ($request->session()->has('device_limit_ticket')) {
            // the device limit undid this sign in: send the person to the screen where one device can be removed
            return response()->json(['status' => 'device_limit', 'message' => 'Your account is already signed in on the maximum number of devices.', 'redirect' => 'devices/limit']);
        }

        $complete = trim((string) $user->name) !== '' && !$isNew && $user->mobile && $user->mobile_verified_at;
        \App\Support\LoginDebug::log('6 verify-otp: answering browser', ['redirect' => $complete ? '/' : 'account-settings']);
        return response()->json([
            'status' => 'success',
            'message' => 'Logged in successfully.',
            'redirect' => $complete ? '/' : 'account-settings',
        ]);
    }

    public function mobileNoVerification(Request $request){
         $userData = $request->json('user', []);
        $phoneNumber = isset($userData['phoneNumber']) ? $userData['phoneNumber'] : null;
    
        if($phoneNumber){
            
            $cleanedPhoneNumber = str_replace('+91', '', $phoneNumber);

           $existingUser = User::where('mobile', $phoneNumber)
                    ->orWhere('mobile', $cleanedPhoneNumber)
                    ->first();

            if ($existingUser) {
            
                auth()->login($existingUser, true);
        
                if ($existingUser->name && $existingUser->email) {
                    return response()->json(['status' => 'success', 'message' => 'Logged in Successfully.','redirect' => '/']);
                } else {
                   
                    return response()->json(['status' => 'success', 'message' => 'Logged in Successfully but additional information needed.','redirect' => 'account-settings']);
                }
            } else {
                    $newUser = new User();
                    $newUser->email =$phoneNumber;;
                    $newUser->password = Hash::make('123456dummy');
                    $newUser->type  = "Student";
                    $newUser->reffer_type  = "Telegram";
                    $newUser->reffered_to  = "ASIFT";
                    $newUser->mobile_verified_at = Carbon::now();
                    $newUser->mobile = $phoneNumber;
                    $newUser->filled_column = 0;
                    $newUser->save();
                                auth()->login($newUser, true);
                    return response()->json(['status' => 'success', 'message' => 'Logged in Successfully but additional information needed.','redirect' => 'account-settings']);
            }
        }
        else{
                return response()->json(['status' => 'error', 'message' => 'Invalid Attempt','redirect' => '/']);
        }
    }
    
    
    
    
}
