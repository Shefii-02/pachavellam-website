{{-- Home page only: when the visitor's browser blocks the ad script, a small dismissible notice asks to allow ads.
     Drawn only when website ads are on in admin/ads. Closed with the X it stays closed for 3 days (browser storage). --}}
@php $adClient = \App\Models\SiteSetting::get('adsense_client'); @endphp
@if (request()->is('/') && $adClient && \App\Support\Ads::platformOn('web') && !\App\Support\Ads::suppressed())
    <div id="pvAdblockNotice" role="status" hidden style="position:relative;margin:10px auto;max-width:1100px;width:calc(100% - 24px);padding:12px 44px 12px 14px;border-radius:12px;background:#fff8e1;border:1px solid #f1d98a;color:#5b4a00;font-size:.92rem;line-height:1.4;box-shadow:0 2px 8px rgba(0,0,0,.06)">
        <i class="bi bi-info-circle-fill me-1"></i>
        <b>Ad blocker detected.</b> Pachavellam is free because of ads. Please turn off your ad blocker for this site so we can keep it running. Thank you!
        <button type="button" id="pvAdblockClose" aria-label="Close" style="position:absolute;top:6px;right:8px;width:30px;height:30px;border:0;background:transparent;font-size:1.4rem;line-height:1;color:#5b4a00;cursor:pointer">&times;</button>
    </div>
    <div class="adsbox ad-banner pub_300x250 text-ad" id="pvAdBait" aria-hidden="true" style="position:absolute;left:-9999px;top:-9999px;width:10px;height:10px">&nbsp;</div>
    <script>
    (function () {
        var KEY = 'pv_adblock_notice_closed', DAYS = 3;
        var box = document.getElementById('pvAdblockNotice');
        if (!box) { return; }
        // ?adblock_test=1 on the home page shows the notice at once (to check how it looks)
        var forced = /[?&]adblock_test=1/.test(location.search);
        if (!forced) { try { var t = parseInt(localStorage.getItem(KEY) || '0', 10); if (t && Date.now() - t < DAYS * 864e5) { return; } } catch (e) {} }

        var shown = false;
        function show() { if (shown) { return; } shown = true; box.hidden = false; }
        document.getElementById('pvAdblockClose').addEventListener('click', function () {
            box.hidden = true;
            try { localStorage.setItem(KEY, String(Date.now())); } catch (e) {}
        });

        function baitHidden() {
            var b = document.getElementById('pvAdBait');
            if (!b) { return true; }
            var s = window.getComputedStyle(b);
            return b.offsetHeight === 0 || s.display === 'none' || s.visibility === 'hidden';
        }
        window.addEventListener('load', function () {
            setTimeout(function () {
                if (forced || baitHidden()) { show(); return; }
                // a blocker that leaves the bait alone still blocks Google's ad addresses. Brave / uBlock swap the ad script itself for a harmless
                // stand-in (the request "succeeds"), so also ask an ad address that is blocked without a stand-in.
                fetch('https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js', {method: 'HEAD', mode: 'no-cors', cache: 'no-store'}).catch(show);
                fetch('https://googleads.g.doubleclick.net/pagead/id', {mode: 'no-cors', cache: 'no-store'}).catch(show);
                fetch('https://static.doubleclick.net/instream/ad_status.js', {mode: 'no-cors', cache: 'no-store'}).catch(show);
            }, 1200);
        });
    })();
    </script>
@endif
