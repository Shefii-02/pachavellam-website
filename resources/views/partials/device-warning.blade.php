{{-- Shown once after a sign in that went over the device limit (warning only; see DeviceSessions::blocks). Closed with the X. --}}
@php $deviceWarning = session()->pull('device_warning'); @endphp
@if ($deviceWarning)
    <div id="pvDeviceWarning" role="alert" style="position:relative;margin:10px auto;max-width:1100px;width:calc(100% - 24px);padding:12px 44px 12px 14px;border-radius:12px;background:#fff3cd;border:1px solid #f1d98a;color:#664d03;font-size:.92rem;line-height:1.4">
        <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $deviceWarning }} <a href="{{ url('devices') }}" style="color:inherit;font-weight:700;text-decoration:underline">Manage devices</a>
        <button type="button" aria-label="Close" onclick="document.getElementById('pvDeviceWarning').remove()" style="position:absolute;top:6px;right:8px;width:30px;height:30px;border:0;background:transparent;font-size:1.4rem;line-height:1;color:inherit;cursor:pointer">&times;</button>
    </div>
@endif
