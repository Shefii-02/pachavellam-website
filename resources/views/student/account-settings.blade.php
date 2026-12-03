@extends('web.layout')

@php
    $title = 'Complete your account';
    $accountUser = auth()->user();
    $savedEmail = filter_var($accountUser->email, FILTER_VALIDATE_EMAIL) ? $accountUser->email : '';
    $googleEmail = !empty($accountUser->google_id);
    $needsMobile = !$accountUser->mobile;
    $savedMobile = preg_replace('/^\+?91/', '', (string) $accountUser->mobile);
@endphp

@section('title', $title)

@section('styles')
<style>
    .account-settings-page {
        min-height: 75vh;
        display: grid;
        place-items: center;
        padding: 3rem 1rem;
        background: radial-gradient(circle at 15% 15%, rgba(33, 150, 243, .12), transparent 32%),
                    radial-gradient(circle at 90% 85%, rgba(30, 190, 135, .12), transparent 30%);
    }
    .account-settings-card {
        width: min(100%, 540px);
        overflow: hidden;
        border: 1px solid rgba(15, 42, 67, .08);
        border-radius: 24px;
        background: #fff;
        box-shadow: 0 24px 70px rgba(23, 47, 71, .14);
    }
    .account-settings-heading {
        padding: 2rem 2rem 1.4rem;
        background: linear-gradient(135deg, #f2f8ff, #f3fff9);
    }
    .account-settings-icon {
        display: grid;
        width: 52px;
        height: 52px;
        place-items: center;
        border-radius: 16px;
        color: #0879bd;
        background: #fff;
        box-shadow: 0 8px 20px rgba(8, 121, 189, .12);
        font-size: 1.4rem;
    }
    .account-settings-form { padding: 1.7rem 2rem 2rem; }
    .account-settings-form .form-control {
        min-height: 50px;
        border-radius: 12px;
        border-color: #dce5ed;
        background: #fbfdff;
    }
    .account-settings-form .form-control:focus {
        border-color: #2196f3;
        box-shadow: 0 0 0 .2rem rgba(33, 150, 243, .12);
    }
    .account-settings-phone {
        padding: .85rem 1rem;
        border: 1px solid #e1eaf1;
        border-radius: 12px;
        background: #f7fafc;
    }
    .account-settings-submit { min-height: 50px; border-radius: 12px; font-weight: 700; }
    @media (max-width: 575px) {
        .account-settings-page { padding: 1.5rem .75rem; }
        .account-settings-heading, .account-settings-form { padding-left: 1.25rem; padding-right: 1.25rem; }
    }
</style>
@endsection

@section('content')
<main class="account-settings-page">
    <section class="account-settings-card" aria-labelledby="account-settings-title">
        <header class="account-settings-heading">
            <div class="account-settings-icon mb-3"><i class="bi bi-person-vcard"></i></div>
            <div class="small text-primary fw-bold text-uppercase mb-2">One last step</div>
            <h1 id="account-settings-title" class="h3 text-dark mb-2">Complete your account</h1>
            <p class="text-muted mb-0">Add your full name and verify a mobile number to finish setting up your account.</p>
        </header>

        <form class="account-settings-form" action="{{ route('account-settings-submit') }}" method="POST">
            @csrf

            <div class="mb-3">
                <label for="name" class="form-label fw-semibold text-dark">Full name <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
                       value="{{ old('name', $accountUser->name) }}" autocomplete="name" maxlength="255" required autofocus
                       placeholder="Enter your full name">
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label for="email" class="form-label fw-semibold text-dark">Email address <span class="text-muted fw-normal">(optional)</span></label>
                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                       value="{{ old('email', $savedEmail) }}" autocomplete="email" maxlength="255"
                       placeholder="you@example.com" @if($googleEmail) readonly aria-readonly="true" @endif>
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">@if($googleEmail)This email is from your Google account and can’t be changed here.@else You can add an email now or leave this blank.@endif</div>
            </div>

            @if($needsMobile)
                <div class="account-settings-phone mb-4">
                    <label for="profile-mobile" class="form-label fw-semibold text-dark">Mobile number <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">+</span>
                        <input type="text" id="profile-country-code" class="form-control" value="91" inputmode="numeric" maxlength="4" aria-label="Country code" style="max-width:78px">
                        <input type="tel" id="profile-mobile" class="form-control" value="{{ $savedMobile }}" inputmode="numeric" maxlength="12" autocomplete="tel-national" placeholder="Mobile number">
                        <button class="btn btn-outline-primary" type="button" id="profile-send-otp">Send OTP</button>
                    </div>
                    @error('mobile')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                    <div id="profile-otp-status" class="small mt-2" role="status"></div>
                    <div id="profile-otp-entry" class="mt-3" hidden>
                        <label for="profile-otp" class="form-label small fw-semibold">Enter the 6-digit OTP</label>
                        <div class="input-group">
                            <input type="text" id="profile-otp" class="form-control" inputmode="numeric" maxlength="6" autocomplete="one-time-code" placeholder="6-digit code">
                            <button class="btn btn-primary" type="button" id="profile-verify-otp">Verify</button>
                        </div>
                    </div>
                </div>
            @else
                <div class="account-settings-phone d-flex align-items-center gap-3 mb-4">
                    <i class="bi bi-phone text-primary fs-4"></i>
                    <div>
                        <div class="small text-muted">Mobile number used to sign in</div>
                        <div class="fw-semibold text-dark">{{ $accountUser->mobile }}</div>
                    </div>
                    @if($accountUser->mobile_verified_at)
                        <i class="bi bi-check-circle-fill text-success ms-auto" aria-label="Verified sign-in number"></i>
                    @else
                        <i class="bi bi-lock-fill text-muted ms-auto" aria-label="Saved sign-in number"></i>
                    @endif
                </div>
            @endif

            <button type="submit" class="btn btn-primary w-100 account-settings-submit">
                Save and continue <i class="bi bi-arrow-right ms-1"></i>
            </button>
            <p class="small text-center text-muted mt-3 mb-0"><i class="bi bi-shield-check me-1"></i>Your mobile is saved only after OTP verification. Email is optional.</p>
        </form>
    </section>
</main>

@endsection

@section('scripts')
@if($needsMobile)
<script>
document.addEventListener('DOMContentLoaded', function () {
    const country = document.getElementById('profile-country-code');
    const mobile = document.getElementById('profile-mobile');
    const otp = document.getElementById('profile-otp');
    const otpEntry = document.getElementById('profile-otp-entry');
    const status = document.getElementById('profile-otp-status');
    const sendButton = document.getElementById('profile-send-otp');
    const verifyButton = document.getElementById('profile-verify-otp');
    const saveButton = document.querySelector('.account-settings-submit');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    let sentFor = '';

    const currentPhone = () => '+' + country.value.replace(/\D/g, '') + mobile.value.replace(/\D/g, '');
    const requestOtp = async (url, values) => {
        const response = await fetch(url, {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf},
            body: JSON.stringify(values)
        });
        let body = {};
        try { body = await response.json(); } catch (e) {}
        if (!response.ok) {
            const fallback = response.status === 419 ? 'Your session expired. Refresh the page and try again.'
                : response.status === 401 ? 'Please sign in again.'
                : response.status >= 500 ? 'The SMS service is not responding. Please try again in a minute.'
                : 'Unable to complete this request.';
            throw new Error(body.message || fallback);
        }
        return body;
    };

    saveButton.disabled = true;
    mobile.addEventListener('input', function () {
        if (sentFor && currentPhone() !== sentFor) {
            sentFor = '';
            otpEntry.hidden = true;
            status.textContent = 'The number changed. Send a new OTP to verify it.';
            status.className = 'small mt-2 text-warning';
            saveButton.disabled = true;
        }
    });
    country.addEventListener('input', function () {
        if (sentFor && currentPhone() !== sentFor) {
            sentFor = '';
            otpEntry.hidden = true;
            saveButton.disabled = true;
        }
    });

    sendButton.addEventListener('click', async function () {
        sendButton.disabled = true;
        status.textContent = 'Sending OTP…';
        status.className = 'small mt-2 text-muted';
        try {
            const body = await requestOtp('{{ route('account-settings.mobile.send-otp') }}', {
                country_code: country.value.replace(/\D/g, ''), mobile: mobile.value.replace(/\D/g, '')
            });
            sentFor = currentPhone();
            otpEntry.hidden = false;
            otp.focus();
            status.textContent = body.message;
            status.className = 'small mt-2 text-success';
        } catch (error) {
            status.textContent = error.message;
            status.className = 'small mt-2 text-danger';
        } finally {
            sendButton.disabled = false;
        }
    });

    verifyButton.addEventListener('click', async function () {
        verifyButton.disabled = true;
        status.textContent = 'Verifying OTP…';
        status.className = 'small mt-2 text-muted';
        try {
            const body = await requestOtp('{{ route('account-settings.mobile.verify-otp') }}', {
                country_code: country.value.replace(/\D/g, ''), mobile: mobile.value.replace(/\D/g, ''), otp: otp.value.replace(/\D/g, '')
            });
            status.textContent = body.message;
            status.className = 'small mt-2 text-success';
            mobile.readOnly = true;
            country.readOnly = true;
            sendButton.hidden = true;
            otpEntry.hidden = true;
            saveButton.disabled = false;
        } catch (error) {
            status.textContent = error.message;
            status.className = 'small mt-2 text-danger';
        } finally {
            verifyButton.disabled = false;
        }
    });
});
</script>
@endif
@endsection
