@extends('layouts.kpsc-app')
@extends('kpsc.section')
@section('title', $title)
@section('styles')
    @include('kpsc.hub.styles')
    <style>
        .ss-wrap { max-width: 820px; margin: 0 auto; padding: 14px 0 20px; }
        .ss-hero { background:var(--pv-surface); border:1px solid var(--pv-border); border-radius:20px; overflow:hidden; }
        .ss-cover { height:150px; background:#10243e center/cover; }
        .ss-body { padding:16px; }
        .ss-body h1 { font-size:1.3rem; font-weight:800; margin:0 0 4px; color:var(--pv-text); } .ss-body p { margin:0 0 8px; color:var(--pv-muted); font-size:.9rem; }
        .ss-chips { display:flex; flex-wrap:wrap; gap:6px; margin-bottom:12px; } .ss-chips span { background:var(--pv-chip); border:1px solid var(--pv-border); border-radius:20px; padding:3px 12px; font-size:.76rem; font-weight:700; color:var(--pv-text); }
        .ss-chips span.g { background:#e7f6ef; color:#0a6b46; border-color:transparent; } .ss-chips span.y { background:#fff3d6; color:#8a5500; border-color:transparent; }
        .ss-buy { display:flex; align-items:center; gap:14px; flex-wrap:wrap; border-top:1px solid var(--pv-border); padding-top:14px; }
        .ss-price { font-size:1.6rem; font-weight:800; color:var(--pv-text); } .ss-price s { font-size:.95rem; color:var(--pv-muted); font-weight:500; margin-left:8px; } .ss-price small { display:block; font-size:.74rem; font-weight:500; color:var(--pv-muted); }
        .ss-btn { margin-left:auto; border:0; border-radius:24px; padding:11px 28px; font-weight:800; background:var(--pv-green); color:var(--pv-on-brand) !important; text-decoration:none !important; font-size:.95rem; }
        .ss-msg { border-radius:12px; padding:10px 14px; margin-bottom:12px; font-size:.88rem; } .ss-msg.err { background:#fde8e8; color:#a4242a; } .ss-msg.ok { background:#e7f6ef; color:#0a6b46; }
        .ss-list { display:grid; gap:4px; margin-top:6px; }
        .ss-row { display:flex; align-items:center; gap:10px; padding:11px 12px; border-radius:12px; background:var(--pv-surface); border:1px solid var(--pv-border); color:var(--pv-text) !important; text-decoration:none !important; }
        .ss-row .n { width:26px; text-align:center; color:var(--pv-muted); font-weight:800; font-size:.8rem; } .ss-row .t { flex:1; min-width:0; } .ss-row .t b { display:block; font-size:.9rem; } .ss-row .t small { color:var(--pv-muted); font-size:.74rem; }
        .ss-row.lock { opacity:.85; background:var(--pv-surface-2); cursor:pointer; }
        .ss-st { font-size:.68rem; font-weight:800; border-radius:10px; padding:2px 10px; flex:none; } .ss-st.free { background:#e7f6ef; color:#0a6b46; } .ss-st.unlocked { background:#dbeafe; color:#1d4ed8; } .ss-st.locked { background:#fde8e8; color:#a4242a; }
        .ss-go { flex:none; border-radius:20px; padding:5px 14px; font-size:.78rem; font-weight:800; background:var(--pv-green); color:var(--pv-on-brand) !important; } .ss-go.lk { background:transparent; border:1px solid var(--pv-border); color:var(--pv-muted) !important; }
        .ss-tabs { display:flex; gap:8px; overflow-x:auto; margin:4px 0 12px; padding-bottom:2px; } .ss-tab { flex:none; border:1px solid var(--pv-border); background:var(--pv-surface); color:var(--pv-text); border-radius:22px; padding:8px 16px; font-weight:800; font-size:.84rem; cursor:pointer; white-space:nowrap; }
        .ss-tab span { display:inline-block; min-width:20px; margin-left:6px; border-radius:10px; padding:0 6px; font-size:.72rem; background:var(--pv-chip); text-align:center; } .ss-tab.on { background:var(--pv-green); border-color:var(--pv-green); color:var(--pv-on-brand); } .ss-tab.on span { background:rgba(255,255,255,.25); }
        .ss-pane { display:none; } .ss-pane.on { display:block; }
        .sr-card { display:block; height:100%; background:var(--pv-surface); border:1px solid var(--pv-border); border-radius:16px; overflow:hidden; box-shadow:0 2px 10px rgba(0,0,0,.06); color:var(--pv-text) !important; text-decoration:none !important; } .sr-card .bd { padding:12px; }
        .sr-chip { font-size:.66rem; font-weight:800; border-radius:10px; padding:2px 9px; background:#eef0f3; color:#4b5563; } .sr-chip.live { background:#e53935; color:#fff; } .sr-chip.up { background:#fff1d6; color:#9a5b00; } .sr-chip.lk { background:#fde8e8; color:#a4242a; } .sr-chip.unl { background:#dbeafe; color:#1d4ed8; } .sr-chip.fr { background:#e7f6ef; color:#0a6b46; }
        .sr-go { display:inline-block; border-radius:20px; padding:5px 14px; font-size:.78rem; font-weight:800; background:var(--pv-green); color:var(--pv-on-brand) !important; }
        .sr-go.off { background:var(--pv-surface); border:1px solid var(--pv-border); color:var(--pv-muted) !important; } .sr-go.done { background:transparent; border:1px solid var(--pv-border); color:var(--pv-muted) !important; } .sr-paid { font-size:.62rem; font-weight:800; background:#f59e0b; color:#fff; border-radius:8px; padding:1px 7px; margin-left:6px; }
    </style>
    @include('kpsc.partials.omr-card-style')
@endsection
@section('content')
<div class="page-content-wrapper"><div class="container"><div class="ss-wrap">
    <a href="{{ $back }}" class="small"><i class="bi bi-arrow-left"></i> {{ $exam->short_name ?: $exam->name }} exams</a>
    @if (session('season_msg'))<div class="ss-msg err mt-2"><i class="bi bi-lock-fill me-1"></i>{{ session('season_msg') }}</div>@endif
    @if (session('season_ok'))<div class="ss-msg ok mt-2">{{ session('season_ok') }}</div>@endif

    <div class="ss-hero mt-2">
        @if ($season->cover_image)<div class="ss-cover" style="background-image:url('{{ Storage::url($season->cover_image) }}')"></div>@endif
        <div class="ss-body">
            <h1>{{ $season->title }}</h1>
            @if ($season->tagline)<p>{{ $season->tagline }}</p>@endif
            <div class="ss-chips">
                @if ($season->basis)<span>{{ \App\Models\ExamSeason::BASES[$season->basis] ?? $season->basis }}@if ($season->basis_name): {{ $season->basis_name }}@endif</span>@endif
                @if ($season->starts_on || $season->ends_on)<span><i class="bi bi-calendar3"></i> {{ $season->starts_on?->format('d M Y') ?? '…' }} - {{ $season->ends_on?->format('d M Y') ?? 'running' }}</span>@endif
                <span>{{ count($rows) }} exam{{ count($rows) == 1 ? '' : 's' }}</span>
                @if ($paid)<span class="y">Paid season</span>@if ($freeCount)<span class="g">{{ $freeCount }} free exam{{ $freeCount == 1 ? '' : 's' }}</span>@endif<span>{{ $access->validityLabel($season) }}</span>@else<span class="g">Free - all exams</span>@endif
            </div>
            @if ($season->description)<p style="white-space:pre-line">{{ strip_tags($season->description) }}</p>@endif

            @if ($paid)
                <div class="ss-buy">
                    @php $eff = $access->effectivePrice($season); @endphp
                    <div class="ss-price">₹{{ rtrim(rtrim(number_format($eff, 2), '0'), '.') }}@if ($eff < $season->price)<s>₹{{ rtrim(rtrim(number_format($season->price, 2), '0'), '.') }}</s>@endif<small>one payment · {{ $access->validityLabel($season) }}</small></div>
                    @if ($owns)
                        <span class="ss-btn" style="background:#0a6b46">✓ You have this season</span>
                    @elseif (auth()->check())
                        <a class="ss-btn" href="{{ url('seasons/' . $season->id . '/buy') }}">Buy this season</a>
                    @else
                        <a class="ss-btn" href="{{ url('sign-in') }}">Sign in to buy</a>
                    @endif
                </div>
            @endif
        </div>
    </div>

    @php
        // the three tabs; every list is newest date and time first
        $groups = collect($rows)->groupBy('bucket');
        $tabs = [
            'live' => ['Ongoing & upcoming', $groups->get('live', collect())->values(), 'No ongoing or upcoming exams right now.'],
               'missed' => ['Exam Time Completed · but you did not attend', $groups->get('missed', collect())->values(), 'No completed exam left unattended.'],
            'done' => ['You have Completed Exams', $groups->get('done', collect())->values(), auth()->check() ? 'You have not attended a completed exam yet.' : 'Sign in to see the exams you attended.'],

        ];
        $tabs = array_filter($tabs, fn ($t) => $t[1]->count());   // a tab with no exams is not shown
        $firstTab = array_key_first($tabs);
    @endphp
    <div class="hb-sec"><h2 style="font-size:1.05rem;font-weight:800;color:var(--pv-text)">Exams in this season</h2></div>
    @if (count($rows))
        <div class="ss-tabs" role="tablist">
            @foreach ($tabs as $key => $t)
                <button type="button" class="ss-tab {{ $key === $firstTab ? 'on' : '' }}" data-tab="{{ $key }}" role="tab">{{ $t[0] }} <span>{{ $t[1]->count() }}</span></button>
            @endforeach
        </div>
        @foreach ($tabs as $key => $t)
            <div class="ss-pane {{ $key === $firstTab ? 'on' : '' }}" id="ss-pane-{{ $key }}" role="tabpanel">
                <div class="row g-3">
                    @forelse ($t[1] as $i => $r)
                        @include('kpsc.partials.series-card', ['r' => $r, 'n' => $i + 1, 'lockUrl' => auth()->check() ? url('seasons/' . $season->id . '/buy') : url('sign-in')])
                    @empty
                        <div class="hb-empty"><i class="bi bi-hourglass-split"></i>{{ $t[2] }}</div>
                    @endforelse
                </div>
            </div>
        @endforeach
    @else
        <div class="row g-3"><div class="hb-empty"><i class="bi bi-hourglass-split"></i>No exams in this season yet.</div></div>
    @endif
</div></div></div>
@include('kpsc.partials.omr-card-assets')
<script>
(function () {
    var tabs = document.querySelectorAll('.ss-tab'); if (!tabs.length) return;
    function show(k) { tabs.forEach(function (t) { t.classList.toggle('on', t.dataset.tab === k); }); document.querySelectorAll('.ss-pane').forEach(function (p) { p.classList.toggle('on', p.id === 'ss-pane-' + k); }); }
    tabs.forEach(function (t) { t.addEventListener('click', function () { show(t.dataset.tab); try { history.replaceState(null, '', '#' + t.dataset.tab); } catch (e) {} }); });   // the open tab is kept in the URL (#live, #done, #missed)
    var fromUrl = function () { var h = (location.hash || '').slice(1); return document.getElementById('ss-pane-' + h) ? h : null; };
    var h0 = fromUrl(); if (h0) show(h0);
    window.addEventListener('hashchange', function () { var h = fromUrl(); if (h) show(h); });
})();
</script>
@endsection
