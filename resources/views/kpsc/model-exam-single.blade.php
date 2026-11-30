@extends('layouts.without-bottom')
@extends('kpsc.section_header')
@php
    date_default_timezone_set('Asia/Kolkata');
    $title = 'KPSC-Model Exam';
    $ended = $examdetails->ended_at && strtotime($examdetails->ended_at) <= time();
    $qpUrl = $examdetails->qp_file ? url(Storage::url('model-exam/' . $examdetails->qp_file)) : null;
    $akUrl = $examdetails->answer_file ? url(Storage::url('model-exam/' . $examdetails->answer_file)) : null;
@endphp
@section('title', $title)
@if (!$qpUrl && !$instruction)@section('no_ads', '1')@endif   {{-- nothing to read on the page: no ads --}}
@section('styles')
    <style>
        .xt-wrap { max-width: 980px; margin: 0 auto; padding: 14px 0 24px; }
        .xt-tabs { display:flex; gap:6px; border-bottom:2px solid var(--pv-border,#e5e7eb); margin:10px 0 12px; overflow-x:auto; }
        .xt-tab { border:0; background:transparent; padding:9px 18px; font-weight:800; font-size:.9rem; color:var(--pv-muted,#667); border-bottom:3px solid transparent; margin-bottom:-2px; white-space:nowrap; }
        #pane-lb .lb-head { background:linear-gradient(160deg,#1b2a41,#0a8f5b); color:#fff; padding:14px 16px 0; border-radius:14px 14px 0 0; }
        #pane-lb .lb-head h5 { font-size:1rem; font-weight:800; margin:0; color:#fff; } #lbSub { font-size:.78rem; color:#fff; opacity:.85; display:block; margin-top:2px; }
        .lb-podium { display:flex; align-items:flex-end; justify-content:center; gap:8px; padding:16px 6px 0; min-height:190px; }
        .lb-pd { flex:1; max-width:120px; text-align:center; color:#fff; } .lb-pd .av { width:46px; height:46px; margin:0 auto 4px; border-radius:50%; background:#fff; color:#1b2a41; font-weight:800; display:flex; align-items:center; justify-content:center; border:3px solid var(--c); position:relative; }
        .lb-pd.p1 .av { width:58px; height:58px; font-size:1.2rem; } .lb-pd .crown { position:absolute; top:-18px; left:50%; transform:translateX(-50%); color:#ffd23f; font-size:1.2rem; }
        .lb-pd .nm { font-size:.76rem; font-weight:700; line-height:1.2; max-height:2.4em; overflow:hidden; } .lb-pd .mk { font-size:.72rem; opacity:.85; }
        .lb-pd .bar { margin-top:6px; border-radius:10px 10px 0 0; background:var(--c); color:#1b2a41; font-weight:900; font-size:1.3rem; display:flex; align-items:center; justify-content:center; } .lb-pd.p1 .bar { height:74px; } .lb-pd.p2 .bar { height:54px; } .lb-pd.p3 .bar { height:40px; }
        .lb-pd.p1 { --c:#ffc83d; } .lb-pd.p2 { --c:#cfd6df; } .lb-pd.p3 { --c:#e0a070; } .lb-pd.me .av { box-shadow:0 0 0 3px #22c55e; }
        #lbList { padding:8px 0; }
        .lb-row { display:flex; align-items:center; gap:10px; padding:9px 10px; border-radius:12px; margin-bottom:5px; background:var(--pv-surface-2,#f3f5f7); }
        .lb-row .rk { width:30px; text-align:center; font-weight:800; color:var(--pv-muted,#667); } .lb-row .nm { flex:1; min-width:0; font-weight:700; font-size:.88rem; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; } .lb-row small { color:var(--pv-muted,#667); display:block; font-weight:500; font-size:.7rem; }
        .lb-row .mk { font-weight:800; color:#0a8f5b; }
        .lb-row.me { background:#e7f6ef; border:2px solid #22c55e; box-shadow:0 0 0 3px rgba(34,197,94,.25); } .lb-row.me .nm { color:#0a6b46; }
        #lbMe { position:sticky; bottom:0; z-index:3; box-shadow:0 -6px 16px rgba(0,0,0,.15); border-top:2px solid #22c55e; background:#e7f6ef; padding:10px 14px; display:none; border-radius:0 0 14px 14px; } #lbMe .lb-row { margin:0; background:transparent; padding:0; } #lbMe .tag { font-size:.68rem; font-weight:800; color:#0a6b46; text-transform:uppercase; letter-spacing:.05em; }
        .lb-msg { text-align:center; color:var(--pv-muted,#667); padding:24px 10px; font-size:.88rem; }
        .xt-tab.on { color:#0a8f5b; border-color:#0a8f5b; } .xt-tab[disabled] { opacity:.45; }
        .xt-pane { display:none; } .xt-pane.on { display:block; }
        .xt-bar { display:flex; gap:8px; justify-content:flex-end; margin-bottom:8px; }
                .xt-timer { position:sticky; top:0; z-index:5; background:var(--pv-surface,#fff); border:1px solid var(--pv-border,#e5e7eb); border-radius:12px; padding:8px 12px; margin-bottom:8px; }
        .xt-timer .row1 { display:flex; align-items:center; gap:8px; flex-wrap:wrap; } .xt-clock { font-variant-numeric:tabular-nums; font-size:1.25rem; font-weight:800; min-width:92px; }
        .xt-timer button { border:0; border-radius:18px; padding:5px 14px; font-size:.8rem; font-weight:800; background:var(--pv-chip,#eef0f3); color:var(--pv-text,#111); } .xt-timer button.pri { background:#0a8f5b; color:#fff; } .xt-timer button.stop { background:#e53935; color:#fff; }
        .xt-info { font-size:.78rem; color:var(--pv-muted,#667); } .xt-about { margin-top:22px; line-height:1.6; font-size:.92rem; } .xt-about h5 { font-weight:800; margin:14px 0 6px; }
        .xt-mark { max-width:520px; background:var(--pv-surface,#fff); border:1px solid var(--pv-border,#e5e7eb); border-radius:14px; padding:16px; }
        .xt-mk-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(100px,1fr)); gap:10px; } .xt-mk-grid div { background:var(--pv-chip,#eef0f3); border-radius:12px; padding:10px; text-align:center; } .xt-mk-grid b { display:block; font-size:1.25rem; } .xt-mk-grid small { color:var(--pv-muted,#667); font-weight:700; }
        .xt-note { font-size:.8rem; color:var(--pv-muted,#667); margin:6px 0 0; }
    </style>
@endsection
@section('content')
    <div class="page-content-wrapper"><div class="container"><div class="xt-wrap">
        <h4>Exam : <span class="text-info">{{ $examdetails->examtitle }}</span></h4>

        @if (!empty($notStarted))
            @include('kpsc.partials.exam-instructions', ['exam' => $examdetails, 'instruction' => $instruction, 'meta' => array_filter(['Ends' => $examdetails->ended_at ? date('d M Y, h:i a', strtotime($examdetails->ended_at)) : null]), 'startsAt' => $startsAt])
        @else
        <div class="xt-tabs" role="tablist">
            <button class="xt-tab" data-pane="ins">Instructions</button>
            <button class="xt-tab" data-pane="qp">Question paper</button>
            <button class="xt-tab" data-pane="ak" id="akTab">Answer key</button>
            <button class="xt-tab" data-pane="mk" id="mkTab">{{ $myMark ? 'My marks' : 'Upload marks' }}</button>
            <button class="xt-tab" data-pane="lb" id="lbTab">Leaderboard</button>
        </div>

        <div class="xt-pane" id="pane-ins">
            @include('kpsc.partials.exam-instructions', ['exam' => $examdetails, 'instruction' => $instruction, 'meta' => array_filter(['Ends' => $examdetails->ended_at ? date('d M Y, h:i a', strtotime($examdetails->ended_at)) : null])])
        </div>

        <div class="xt-pane" id="pane-qp">
            <div class="xt-timer" id="tm">
                <div class="row1">
                    <span id="tmOn" style="font-weight:800;font-size:.85rem">⏱ Timer (optional)</span>
                    <span id="tmBody" class="row1">
                        <span class="xt-clock" id="tmClock">00:00:00</span>
                        <button type="button" class="pri" id="tmStart">Start</button><button type="button" id="tmPause" style="display:none">Pause</button><button type="button" class="pri" id="tmResume" style="display:none">Resume</button><button type="button" class="stop" id="tmStop" style="display:none">Stop</button><button type="button" id="tmReset" style="display:none">Reset</button>
                    </span>
                </div>
                <div class="xt-info" id="tmInfo">@if ($timing['avg']) Average time taken by {{ $timing['count'] }} students: <b>{{ floor($timing['avg'] / 60) }} min {{ $timing['avg'] % 60 }} s</b> @else Time yourself: start, pause or stop the timer while you write the paper. @endif</div>
            </div>
            @if ($qpUrl)@include('kpsc.partials.pdf-viewer', ['pdfId' => 'qp', 'pdfUrl' => $qpUrl])@else<p class="text-muted">The question paper is not uploaded yet.</p>@endif
            <p class="xt-note">Write your answers on the OMR sheet. The answer key opens once the paper has been started.</p>
        </div>

        <div class="xt-pane" id="pane-mk">
            @if (session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
            @if ($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif
            @if ($myMark)
                @php $mScore = round((float) $myMark->total_mark, 2); $cut = $examdetails->cutoff_mark !== null ? (float) $examdetails->cutoff_mark : null; @endphp
                <div class="xt-mark">
                    <h5 class="mb-3">Your uploaded marks</h5>
                    <div class="xt-mk-grid">
                        <div><b>{{ $mScore }}</b><small>Score</small></div>
                        <div><b>{{ (int) $myMark->right_answer }}</b><small>Correct</small></div>
                        <div><b>{{ (int) $myMark->wrong_answer }}</b><small>Wrong</small></div>
                        @if ($myTime)<div><b>{{ floor($myTime / 60) }}m {{ $myTime % 60 }}s</b><small>Time taken</small></div>@endif
                    </div>
                    <p class="xt-note mt-2">Uploaded on {{ $myMark->answer_uploaded ? date('d M Y, h:i a', strtotime($myMark->answer_uploaded)) : '' }}. Marks can be uploaded once per exam.</p>
                    @if ($cut !== null)
                        @if ($mScore < $cut)<div class="alert alert-danger py-2 mb-0"><b>Below cutoff.</b> Your score {{ $mScore }} is {{ round($cut - $mScore, 2) }} short of the cutoff {{ $cut }}. Keep practising!</div>
                        @else<div class="alert alert-success py-2 mb-0"><b>Above cutoff</b> ({{ $cut }}). Well done!</div>@endif
                    @endif
                </div>
            @else
            @guest
                <div class="xt-mark"><h5 class="mb-1">Upload your marks</h5><p class="xt-note mb-3">Sign in to upload your marks and see them here.</p><a class="btn btn-success" href="{{ url('sign-in') }}">Sign in</a></div>
            @else
                <form method="POST" action="{{ url('kpsc/model-exam/store-result/' . $examdetails->id) }}" class="xt-mark">
                    @csrf
                    <h5 class="mb-1">Upload your marks</h5>
                    <p class="xt-note mb-3">Check your OMR sheet with the answer key, then enter your counts. Uploading as <b>{{ auth()->user()->name }}</b>. Marks can be uploaded once.</p>
                    <div class="row g-3">
                        <div class="col-6"><label class="form-label">Correct answers</label><input class="form-control" type="number" min="0" required name="correct_answer" autocomplete="off"></div>
                        <div class="col-6"><label class="form-label">Wrong answers</label><input class="form-control" type="number" min="0" required name="wrong_answer" autocomplete="off"></div>
                    </div>
                    <button class="btn btn-success mt-3" type="submit">Save my marks</button>
                </form>
            @endguest
            @endif
        </div>

        <div class="xt-pane" id="pane-ak">
            @if ($akUrl)@include('kpsc.partials.pdf-viewer', ['pdfId' => 'ak', 'pdfUrl' => $akUrl])@else<p class="text-muted">The answer key is not uploaded yet.</p>@endif
            <p class="xt-note">Check your OMR sheet, then open the <b>Upload marks</b> tab to save your result.</p>
        </div>

        <div class="xt-pane" id="pane-lb">
            <div class="lb-head"><h5>Leaderboard</h5><small id="lbSub"></small><div class="lb-podium" id="lbPodium"></div></div>
            <div id="lbList"><div class="lb-msg">Loading…</div></div>
            <div id="lbMe"><div class="tag">Your rank</div><div class="lb-row" id="lbMeRow"></div><div id="lbCut" class="small pb-1"></div></div>
            <button type="button" class="btn btn-outline-success btn-sm mt-2" id="lbMore" style="display:none">Load more</button>
        </div>
        @endif

        <div class="xt-about">
            <h5>About this OMR exam</h5>
            <p>{{ $examdetails->examtitle }} is a model OMR exam for Kerala PSC preparation. Download the question paper, write your answers on a printed OMR sheet in exam conditions, then check them with the answer key and upload your marks to see where you stand on the leaderboard.</p>
            <h5>How to attempt</h5>
            <ol>
                <li>Read the instructions and tick that you understood them, then press <b>Start exam</b>.</li>
                <li>Open the <b>Question paper</b> tab and mark your answers on the OMR sheet. Use the optional timer to see how long you take.</li>
                <li>Open the <b>Answer key</b> tab, count your correct and wrong answers and calculate your mark (1 mark for a correct answer, 1/3 mark deducted for a wrong one).</li>
                <li>Open the <b>Upload marks</b> tab and save your counts. {{ $examdetails->leaderboard_mode === 'always' ? 'The leaderboard is open to everyone.' : 'The leaderboard opens when the exam ends.' }}</li>
            </ol>
            <h5>Why time yourself?</h5>
            <p>The Kerala PSC written test is a race against the clock. Recording the time you take on each model exam shows whether you are getting faster, and comparing it with the average time of other students tells you where you need more speed practice.</p>
            @if ($timing['avg'])<p class="mb-0">Average time taken so far: <b>{{ floor($timing['avg'] / 60) }} min {{ $timing['avg'] % 60 }} s</b> ({{ $timing['count'] }} students).</p>@endif
        </div>
        {{-- one small ad at the end of the page (admin/ads: "Exam instructions page"); never over the question paper or the upload form --}}
        @include('partials.ad-slot', ['type' => 'web_banner', 'page' => 'exam_intro', 'compact' => true])
    </div></div></div>
    @include('kpsc.partials.exam-report', ['examId' => $examdetails->id])
@endsection
@section('scripts')
@if (empty($notStarted))
    <script>
    (function () {
        var id = @json($examdetails->id), key = 'omr_started_' + id;
        var seen = false; try { seen = localStorage.getItem(key) === '1'; } catch (e) {}
        // the key opens when the paper was started, marks were uploaded, or the exam is over
        var keyOpen = @json($ended || $uploaded) || seen;   // the paper and the key are open
        var tabs = document.querySelectorAll('.xt-tab'), akTab = document.getElementById('akTab'), qpTab = document.querySelector('.xt-tab[data-pane=qp]'), mkTab = document.getElementById('mkTab');
        // the instructions come first: the question paper and the answer key open after "Start exam" (or when the exam is over / marks are uploaded)
        function show(name, fromHash) {
            if (name !== 'ins' && name !== 'lb' && !keyOpen) return;
            if (!fromHash) { try { history.replaceState(null, '', '#' + name); } catch (e) {} }   // the open tab is kept in the URL (#qp, #ak, #mk, #lb)
            if (name === 'lb') loadLb();
            tabs.forEach(function (t) { t.classList.toggle('on', t.dataset.pane === name); });
            document.querySelectorAll('.xt-pane').forEach(function (p) { p.classList.toggle('on', p.id === 'pane-' + name); });
            if (window.pvStart && window.pvStart[name]) window.pvStart[name]();   // the PDF loads when its tab opens
        }
        // leaderboard tab: 25 per page, opens when the exam has ended
        var lbPage = 0, lbBusy = false, lbDone = false;
        var esc = function (t) { return String(t == null ? '' : t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
        var lbRow = function (a) { return '<div class="lb-row' + (a.me ? ' me' : '') + '"><span class="rk">' + a.rank + '</span><span class="nm">' + esc(a.name) + (a.me ? ' (You)' : '') + '<small>' + a.right + ' right · ' + a.wrong + ' wrong</small></span><span class="mk">' + a.mark + '</span></div>'; };
        function lbPodium(rows) {
            document.getElementById('lbPodium').innerHTML = [[0, 'p1'], [1, 'p2'], [2, 'p3']].filter(function (x) { return rows[x[0]]; }).map(function (x) {
                var a = rows[x[0]];
                return '<div class="lb-pd ' + x[1] + (a.me ? ' me' : '') + '"><div class="av">' + (x[0] === 0 ? '<i class="bi bi-trophy-fill crown"></i>' : '') + esc((a.name || '?').trim().charAt(0).toUpperCase()) + '</div><div class="nm">' + esc(a.name) + '</div><div class="mk">' + a.mark + ' marks</div><div class="bar">' + a.rank + '</div></div>';
            }).join('');
        }
        function loadLb() {
            if (lbBusy || lbDone) return; lbBusy = true;
            var list = document.getElementById('lbList'), more = document.getElementById('lbMore');
            fetch(@json(url('kpsc/model-exam-leaderboard-data/' . $examdetails->id)) + '?page=' + (lbPage + 1), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin', cache: 'no-store' })
                .then(function (r) { return r.json(); }).then(function (d) {
                    lbBusy = false; lbPage++;
                    if (!d.ended) { lbDone = true; list.innerHTML = '<div class="lb-msg"><i class="bi bi-hourglass-split d-block fs-3"></i>The leaderboard opens when the exam ends.</div>'; return; }
                    if (lbPage === 1) {
                        list.innerHTML = '';
                        document.getElementById('lbSub').textContent = d.total + ' student' + (d.total == 1 ? '' : 's') + (d.cutoff != null ? ' · Cutoff ' + d.cutoff : '');
                        lbPodium(d.rows.slice(0, 3));
                        if (!d.rows.length) list.innerHTML = '<div class="lb-msg">No marks uploaded yet.</div>';
                        if (d.me) {
                            document.getElementById('lbMeRow').innerHTML = '<span class="rk">#' + d.me.rank + '</span><span class="nm">' + esc(d.me.name) + '<small>' + d.me.right + ' right · ' + d.me.wrong + ' wrong</small></span><span class="mk">' + d.me.mark + '</span>';
                            document.getElementById('lbCut').innerHTML = d.cutoff == null ? '' : (d.me.below
                                ? '<b style="color:#a4242a"><i class="bi bi-exclamation-triangle-fill"></i> Below cutoff.</b> Your mark ' + d.me.mark + ' is ' + (Math.round((d.cutoff - d.me.mark) * 100) / 100) + ' short of the cutoff ' + d.cutoff + '.'
                                : '<b style="color:#0a6b46"><i class="bi bi-check-circle-fill"></i> Above cutoff</b> (' + d.cutoff + '). Well done!');
                            if (d.me.rank > 3) document.getElementById('lbMe').style.display = 'block';   // top 3 are already on the podium
                        }
                    }
                    list.insertAdjacentHTML('beforeend', d.rows.filter(function (a) { return a.rank > 3; }).map(lbRow).join(''));
                    more.style.display = d.more ? '' : 'none'; if (!d.more) lbDone = true;
                }).catch(function () { lbBusy = false; if (lbPage === 0) document.getElementById('lbList').innerHTML = '<div class="lb-msg">Could not load the leaderboard.</div>'; });
        }
        document.getElementById('lbMore').addEventListener('click', loadLb);
        function unlock() { keyOpen = true; [akTab, qpTab, mkTab].forEach(function (t) { t.disabled = false; t.title = ''; }); }
        if (!keyOpen) { [akTab, qpTab, mkTab].forEach(function (t) { t.disabled = true; t.title = 'Opens after you start the exam'; }); }
        tabs.forEach(function (t) { t.addEventListener('click', function () { show(t.dataset.pane); }); });

        // the optional timer: start / pause / resume / stop; kept in the browser so a refresh does not lose it, saved on stop
        var tk = 'omr_timer_' + id, T = { e: 0, s: null, done: false, on: false };
        try { T = Object.assign(T, JSON.parse(localStorage.getItem(tk) || '{}')); } catch (e) {}
        var $ = function (x) { return document.getElementById(x); }, tick = null;
        var save = function () { try { localStorage.setItem(tk, JSON.stringify(T)); } catch (e) {} };
        var el = function () { return T.e + (T.s ? Date.now() - T.s : 0); };
        var fmt = function (ms) { var s = Math.floor(ms / 1000), p = function (n) { return (n < 10 ? '0' : '') + n; }; return p(Math.floor(s / 3600)) + ':' + p(Math.floor(s / 60) % 60) + ':' + p(s % 60); };
        var mins = function (s) { return Math.floor(s / 60) + ' min ' + (s % 60) + ' s'; };
        function draw() {
                        var run = !!T.s, idle = !run && !T.e && !T.done, paused = !run && T.e && !T.done;
            $('tmStart').style.display = idle ? '' : 'none'; $('tmPause').style.display = run ? '' : 'none'; $('tmResume').style.display = paused ? '' : 'none';
            $('tmStop').style.display = (run || paused) ? '' : 'none'; $('tmReset').style.display = T.done ? '' : 'none';
            $('tmClock').textContent = fmt(el());
            if (run && !tick) tick = setInterval(function () { $('tmClock').textContent = fmt(el()); }, 500);
            if (!run && tick) { clearInterval(tick); tick = null; }
        }
        $('tmStart').onclick = function () { T.e = 0; T.s = Date.now(); T.done = false; save(); try { localStorage.setItem(key, '1'); } catch (e) {} unlock(); draw(); };
        $('tmPause').onclick = function () { T.e = el(); T.s = null; save(); draw(); };
        $('tmResume').onclick = function () { T.s = Date.now(); save(); draw(); };
        $('tmReset').onclick = function () { T = { e: 0, s: null, done: false, on: true }; save(); draw(); };
        $('tmStop').onclick = function () {
            T.e = el(); T.s = null; T.done = true; save(); draw();
            var secs = Math.round(T.e / 1000);
            if (secs < 10) { $('tmInfo').textContent = 'Too short to record.'; return; }
            var fd = new FormData(); fd.append('seconds', secs);
            fetch(@json(url('kpsc/model-exam/' . $examdetails->id . '/time')), { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': @json(csrf_token()), 'Accept': 'application/json' } })
                .then(function (r) { if (!r.ok) throw 0; return r.json(); })
                .then(function (d) { $('tmInfo').innerHTML = 'You took <b>' + mins(secs) + '</b>.' + (d.avg ? ' Average of ' + d.count + ' students: <b>' + mins(d.avg) + '</b>.' : ''); })
                .catch(function () { $('tmInfo').innerHTML = 'You took <b>' + mins(secs) + '</b> (could not save).'; });
        };
        draw();

        document.addEventListener('exam-start', function () { try { localStorage.setItem(key, '1'); } catch (e) {} unlock(); show('qp'); });
        var fromUrl = function () { var h = (location.hash || '').slice(1); return document.getElementById('pane-' + h) ? h : null; };
        window.addEventListener('hashchange', function () { var h = fromUrl(); if (h) show(h, true); });
        show(@json(session('success') || $errors->any() ? 'mk' : 'ins'), true);
        var h0 = fromUrl(); if (h0 && !(@json((bool) (session('success') || $errors->any())))) show(h0, true);
    })();
    </script>
@endif
@endsection
