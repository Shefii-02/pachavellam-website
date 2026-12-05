@extends('kpsc.tests.layout')
@section('title', $title)
@section('styles')
<style>
    /* the mock-test look: top bar with timer + Submit, question card with Save, palette on the right */
    :root { --opt: var(--pv-surface-2); --fs: 16px; --pri: #1a63e0; --ok: #0a8f5b; --bad: #e0314b; --mark: #7c4dff; }
    body { background: var(--pv-bg, var(--pv-surface)); color: var(--pv-text); min-height: 100vh; height: auto; }
    .m-wrap { max-width: 1180px; margin: 0 auto; padding: 10px 12px 90px; width: 100%; }
    .m-top { position: sticky; top: 0; z-index: 20; display: flex; align-items: center; gap: 10px; background: var(--pv-surface); border: 1px solid var(--pv-border); border-radius: 14px; padding: 8px 12px; margin-bottom: 10px; }
    .m-top h1 { font-size: 1rem; font-weight: 800; margin: 0; flex: 1; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .m-chip { border-radius: 20px; padding: 4px 12px; font-weight: 800; font-size: .85rem; background: var(--pv-surface-2); border: 1px solid var(--pv-border); white-space: nowrap; font-variant-numeric: tabular-nums; }
    .m-chip.low { background: #fde8e8; color: #a4242a; border-color: transparent; animation: mP 1s infinite; } @keyframes mP { 50% { opacity: .55; } }
    .m-btn { border: 1px solid var(--pv-border); background: var(--pv-surface); color: var(--pv-text); border-radius: 10px; padding: 8px 14px; font-weight: 700; font-size: .88rem; display: inline-flex; align-items: center; justify-content: center; gap: 6px; }
    .m-btn.pri { background: var(--pri); border-color: var(--pri); color: #fff; } .m-btn.bad { background: var(--bad); border-color: var(--bad); color: #fff; }
    .m-btn.mark { border-color: var(--mark); color: var(--mark); } .m-btn.on { background: #ece6ff; } .m-btn:disabled { opacity: .45; cursor: not-allowed; }
    .m-sec { border: 1px solid var(--pv-border); background: var(--pv-surface-2); color: var(--pv-text); border-radius: 10px; padding: 6px 10px; font-weight: 700; font-size: .82rem; max-width: 36vw; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .m-grid { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 12px; align-items: start; }
    .m-card { background: var(--pv-surface); border: 1px solid var(--pv-border); border-radius: 16px; padding: 16px; }
    .m-qh { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 10px; } .m-qh b { font-size: 1rem; } .m-qh .sp { flex: 1; }
    .m-qh .m-st { font-size: .68rem; font-weight: 800; border-radius: 10px; padding: 2px 10px; background: #ece6ff; color: #5b34d6; }
    .m-q { font-size: calc(var(--fs) * 1.08); line-height: 1.6; margin-bottom: 14px; overflow-wrap: anywhere; background: var(--opt); border-radius: 12px; padding: 12px 14px; }
    .m-q img, .m-opt img { max-width: 100%; height: auto; } .m-q table { border-collapse: collapse; } .m-q td, .m-q th { border: 1px solid var(--pv-border); padding: 4px 8px; }
    .m-opts { display: grid; gap: 8px; }
    .m-opt { display: flex; gap: 12px; align-items: flex-start; width: 100%; text-align: left; background: var(--opt); color: var(--pv-text); border: 2px solid var(--pv-border); border-radius: 12px; padding: 12px 14px; font-size: var(--fs); line-height: 1.45; }
    .m-opt .l { flex: none; width: 28px; height: 28px; border-radius: 50%; border: 2px solid var(--pv-border); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: .82rem; }
    .m-opt .x { flex: 1; min-width: 0; }
    .m-opt:hover { border-color: #9db9ee; } .m-opt.sel { border-color: var(--pri); background: rgba(26, 99, 224, .08); } .m-opt.sel .l { background: var(--pri); border-color: var(--pri); color: #fff; }
    .m-bar { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--pv-border); position: sticky; bottom: 0; background: var(--pv-surface); } .m-bar .sp { flex: 1; }
    .m-pal h6 { font-size: .82rem; font-weight: 800; margin: 0 0 8px; display: flex; align-items: center; } .m-pal h6 span { margin-left: auto; color: var(--pv-muted); font-weight: 600; }
    .m-fil { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 8px; } .m-fil button { border: 1px solid var(--pv-border); background: var(--pv-surface); color: var(--pv-text); border-radius: 16px; padding: 4px 12px; font-size: .76rem; font-weight: 700; } .m-fil button.on { background: var(--pri); border-color: var(--pri); color: #fff; }
    .m-fil.secs button.on { background: var(--pv-text); border-color: var(--pv-text); color: var(--pv-surface); }
    .m-fil button:disabled { opacity: .45; }
    .m-nums { display: grid; grid-template-columns: repeat(5, 1fr); gap: 7px; max-height: 48vh; overflow: auto; padding: 2px; }
    .m-n { position: relative; height: 38px; border-radius: 9px; border: 2px solid transparent; font-weight: 800; font-size: .85rem; background: #e9edf3; color: #52607a; }
    .m-n.skip { background: #fde8e8; color: #a4242a; } .m-n.ans { background: var(--ok); color: #fff; } .m-n.mark, .m-n.markans { background: var(--mark); color: #fff; }
    .m-n.markans::after { content: ''; position: absolute; right: 3px; bottom: 3px; width: 9px; height: 9px; border-radius: 50%; background: #3ddc97; border: 1.5px solid #fff; }
    .m-n.cur { border-color: var(--pri); box-shadow: 0 0 0 2px rgba(26, 99, 224, .25); } .m-n.dim { opacity: .25; } .m-n:disabled { opacity: .4; }
    .m-leg { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 10px; font-size: .74rem; color: var(--pv-muted); margin-top: 12px; } .m-leg i { display: inline-block; width: 14px; height: 14px; border-radius: 4px; vertical-align: -2px; margin-right: 6px; }
    .m-keys { font-size: .72rem; color: var(--pv-muted); margin: 10px 0 0; }
    .m-pbtn { display: none; }
    [data-theme="dark"] .m-n { background: #222c3b; color: #a8b4c8; } [data-theme="dark"] .m-n.skip { background: #3a1f26; color: #ff9aa9; } [data-theme="dark"] .m-btn.on { background: #2a2150; }
    @media (prefers-color-scheme: dark) { :root:not([data-theme="light"]) .m-n { background: #222c3b; color: #a8b4c8; } :root:not([data-theme="light"]) .m-n.skip { background: #3a1f26; color: #ff9aa9; } :root:not([data-theme="light"]) .m-n.ans, :root:not([data-theme="light"]) .m-n.mark, :root:not([data-theme="light"]) .m-n.markans { color: #fff; } }
    .p-radio { display: flex; align-items: center; gap: 14px; padding: 12px 4px; width: 100%; border: 0; background: none; color: var(--pv-text); font-size: 1rem; text-align: left; }
    .p-radio i { width: 26px; height: 26px; border-radius: 50%; border: 2px solid var(--pv-border); flex: none; } .p-radio[aria-checked="true"] i { border: 7px solid var(--pri); } .p-radio:disabled { color: var(--pv-muted); opacity: .55; }
    .m-ad { display: flex; justify-content: center; align-items: center; min-height: 50px; margin: 14px 0 0; overflow: hidden; }
    .m-ad-d { margin-top: 12px; } .m-ad-m { display: none; }
    .p-summary { overflow-x: auto; }
    @media (max-width: 900px) {
        .m-ad-d { display: none; } .m-ad-m { display: flex; }
        .m-grid { grid-template-columns: 1fr; } .m-pbtn { display: inline-flex; } .m-sidecol { display: none; } .m-bar .m-btn { flex: 1 1 auto; padding: 10px 8px; }
        .m-sec { max-width: 28vw; }
    }
    @media (max-width: 600px) {
        .m-wrap { padding: 8px 8px 90px; }
        /* two rows: pause + title, then the clock and the buttons - nothing runs off the screen */
        .m-top { flex-wrap: wrap; gap: 6px 6px; padding: 8px; }
        .m-top h1 { flex: 1 1 0; font-size: .95rem; }
        .m-top .m-chip { order: 2; margin-right: auto; padding: 4px 9px; font-size: .8rem; }
        .m-top .m-sec { order: 1; flex: 1 0 100%; max-width: 100%; text-align: left; }
        .m-top > .m-btn { padding: 7px 10px; font-size: .82rem; }
        .m-top #fsm, .m-top #fsp, .m-top #langBtn, .m-top #palBtn, .m-top #subBtn { order: 3; }
        .m-bar { flex-wrap: wrap; }
        .m-bar .sp { display: none; }
        .m-bar #prevBtn, .m-bar #clearBtn { flex: 1 1 40%; } .m-bar #markBtn, .m-bar #bmBtn, .m-bar #nextBtn { flex: 1 1 30%; }
    }
</style>
@endsection
@section('content')
<div class="m-wrap">
    <div class="m-top">
        <button class="m-btn bad" id="pauseBtn" aria-label="Pause test" title="Pause"><i class="bi bi-pause-fill"></i></button>
        <h1>{{ $exam->title }}</h1>
        <button class="m-sec" id="secBtn" aria-haspopup="dialog"><span id="secName"></span> <i class="bi bi-chevron-down"></i></button>
        <span class="m-chip" id="clockChip" title="Time left">⏱ <span id="clock">--:--</span></span>
        <button class="m-btn" id="langBtn" aria-label="Change language" title="Language" hidden><i class="bi bi-translate"></i></button>
        <button class="m-btn" id="fsm" title="Smaller text">A−</button><button class="m-btn" id="fsp" title="Larger text">A+</button>
        <button class="m-btn m-pbtn" id="palBtn" aria-label="All questions">☰ <span id="palN"></span></button>
        <button class="m-btn bad" id="subBtn">Submit</button>
    </div>
    <div class="m-grid">
        <div class="m-card" id="mQ">
            <div class="m-qh"><b><span id="qHead">Question 1</span> <span style="color:var(--pv-muted);font-weight:600" id="qOf"></span></b><span class="sp"></span>
                <span class="m-st" id="qMarked" hidden>Marked for review</span>
                <span class="t-pill g" id="qRight">+1</span><span class="t-pill r" id="qNeg">-0</span>
                <button type="button" class="m-btn" id="reportBtn" aria-label="Report this question" title="Report this question"><i class="bi bi-flag" style="color:#e5484d"></i></button></div>
            <div class="m-q" id="qText" aria-live="polite"></div>
            <img id="qImg" alt="" hidden style="max-width:100%;margin:-4px 0 12px;border-radius:8px">
            <div class="m-opts" id="qOpts" role="radiogroup" aria-labelledby="qHead"></div>
            <div class="m-bar">
                <button class="m-btn" id="prevBtn">‹ Previous</button><button class="m-btn" id="clearBtn">Clear</button><span class="sp"></span>
                <button class="m-btn mark" id="markBtn">Mark for review</button>
                <button type="button" class="m-btn" id="bmBtn" title="Bookmark this question to your profile">☆ Bookmark</button>
                <button class="m-btn pri" id="nextBtn">Save &amp; Next ›</button>
            </div>
        </div>
        <div class="m-sidecol"><aside class="m-card m-pal m-side" id="side"></aside>
            <div class="m-ad m-ad-d" aria-label="Advertisement"><ins class="adsbygoogle" style="display:inline-block;width:320px;height:50px" data-ad-client="ca-pub-2428477024574809" data-ad-slot="9817390780"></ins></div></div>
    </div>
    {{-- one quiet 320x50 banner, fixed height (no layout jump), never sticky or over the question/buttons:
         wide screens show it under the palette, phones under the question card; only the visible one is requested --}}
    <div class="m-ad m-ad-m" aria-label="Advertisement"><ins class="adsbygoogle" style="display:inline-block;width:320px;height:50px" data-ad-client="ca-pub-2428477024574809" data-ad-slot="9817390780"></ins></div>
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-2428477024574809" crossorigin="anonymous"></script>
    <script>(function () { var el = document.querySelector(window.matchMedia('(max-width: 900px)').matches ? '.m-ad-m ins' : '.m-ad-d ins'); if (el) { try { (window.adsbygoogle = window.adsbygoogle || []).push({}); } catch (e) {} } })();</script>
</div>

{{-- sheets --}}
<div class="t-sheet-bg" id="secSheet" hidden><div class="t-sheet" role="dialog" aria-modal="true" aria-labelledby="secT">
    <div class="t-sheet-hd"><span id="secT">Select Section</span><button class="t-ibtn" data-close aria-label="Close"><i class="bi bi-x-lg"></i></button></div>
    <div class="t-sheet-bd" id="secList" role="radiogroup"></div>
</div></div>

<div class="t-sheet-bg" id="palSheet" hidden><div class="t-sheet" role="dialog" aria-modal="true" aria-label="All questions">
    <div class="t-sheet-hd" style="padding:6px 10px 6px 18px"><span>Question palette</span><button class="t-ibtn" data-close aria-label="Close"><i class="bi bi-x-lg"></i></button></div>
    <div id="palBody" class="t-sheet-bd m-pal" style="min-height:0;flex:1"></div>
</div></div>

<div class="t-sheet-bg" id="dlg" hidden style="align-items:center"><div class="t-sheet center" role="alertdialog" aria-modal="true" aria-labelledby="dlgT" style="max-width:560px">
    <div class="t-sheet-bd"><div style="font-weight:800;font-size:1.1rem" id="dlgT"></div><div id="dlgB" style="color:var(--pv-muted);margin-top:4px"></div></div>
    <div class="t-sheet-ft" style="border:0" id="dlgF"></div>
</div></div>

@php $boot = ['paper' => $paper, 'state' => $state, 'answers' => (object) ($a->answers ?: []), 'lang' => $a->lang, 'q' => $a->current_question_id, 'saved' => $saved ?? []]; @endphp
<script type="application/json" id="paperData">@json($boot)</script>
@endsection
@section('scripts')
<script>
(function () {
    var D = JSON.parse(document.getElementById('paperData').textContent), P = D.paper, S = D.state;
    var SAVE = @json($exam->attemptUrl($a->id, 'save')), REPORT = @json(url('tests/' . $exam->id . '/report')), BACK = @json($exam->publicUrl());
    var CSRF = document.querySelector('meta[name="csrf-token"]').content;
    var LN = { en: 'English', ml: 'മലയാളം', hi: 'हिन्दी', ta: 'தமிழ்', kn: 'ಕನ್ನಡ' };
    var A = D.answers || {}, dirty = {}, lang = D.lang || P.langs[0], langDirty = false;
    var qs = [], secOf = {};
    P.sections.forEach(function (s) { s.questions.forEach(function (q) { qs.push(q); secOf[q.id] = s; }); });
    var cur = 0, left = S.remaining, busy = false, ended = false;
    var $ = function (id) { return document.getElementById(id); };
    var BM = {}; (D.saved || []).forEach(function (k) { BM[k] = 1; }); var BMURL = @json(url('tests/' . $exam->id . '/bookmark'));
    var fs = 16; try { fs = parseInt(localStorage.getItem('mq_fs')) || 16; } catch (e) {}
    function setFs(d) { fs = Math.min(24, Math.max(13, fs + d)); document.documentElement.style.setProperty('--fs', fs + 'px'); try { localStorage.setItem('mq_fs', fs); } catch (e) {} }
    document.documentElement.style.setProperty('--fs', fs + 'px');
    var palFilter = 'all';

    function ans(q) { return A[q.id] || (A[q.id] = { o: [], m: 0, v: 0, t: 0 }); }
    function touch(q) { dirty[q.id] = 1; }
    function sectional() { return S.timing === 'sectional'; }
    function canOpen(sid) { return !sectional() || sid === S.section; }
    function status(q) {
        var a = A[q.id]; if (!a || !a.v) return 'nv';
        var has = a.o && a.o.length;
        return a.m ? (has ? 'markans' : 'mark') : (has ? 'ans' : 'skip');
    }
    function fmt(s) { if (s == null) return 'No limit'; s = Math.max(0, s); var h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), x = s % 60; return (h ? h + ':' + (m < 10 ? '0' : '') : '') + m + ':' + (x < 10 ? '0' : '') + x; }
    function toast(t) { var d = document.createElement('div'); d.className = 't-toast'; d.setAttribute('role', 'status'); d.textContent = t; document.body.appendChild(d); setTimeout(function () { d.remove(); }, 2500); }
    function esc(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }

    // ---------------------------------------------------------------- draw one question
    function show(i) {
        if (i < 0 || i >= qs.length) return;
        if (!canOpen(secOf[qs[i].id].id)) return;
        cur = i;
        var q = qs[i], a = ans(q), t = q.langs[lang] || q.langs[Object.keys(q.langs)[0]];
        if (!a.v) { a.v = 1; touch(q); }
        $('secName').textContent = secOf[q.id].title;
        $('qHead').textContent = 'Question ' + q.n; $('qOf').textContent = 'of ' + qs.length;
        $('qMarked').hidden = !a.m;
        $('bmBtn').textContent = BM[q.id] ? '★ Bookmarked' : '☆ Bookmark';
        $('palN').textContent = counts(null).ans + counts(null).markans + '/' + qs.length;
        $('qRight').textContent = '+' + q.right; $('qNeg').textContent = '-' + q.neg; $('qNeg').hidden = !q.neg;
        $('qText').innerHTML = t.q || '';
        $('qImg').hidden = !q.img; if (q.img) $('qImg').src = q.img;
        var box = $('qOpts'); box.innerHTML = ''; box.setAttribute('role', q.type === 'multiple' ? 'group' : 'radiogroup');
        q.oimg.forEach(function (img, k) {
            var b = document.createElement('button'), on = a.o.indexOf(k + 1) >= 0;
            b.type = 'button'; b.className = 'm-opt' + (on ? ' sel' : '');
            b.setAttribute('role', q.type === 'multiple' ? 'checkbox' : 'radio'); b.setAttribute('aria-checked', on ? 'true' : 'false');
            b.innerHTML = '<span class="l">' + String.fromCharCode(65 + k) + '</span><span class="x">' + (t.o[k] || '') + (img ? '<img src="' + esc(img) + '" alt="">' : '') + '</span>';
            b.addEventListener('click', function () { pick(k + 1); });
            box.appendChild(b);
        });
        $('prevBtn').disabled = i === 0 || !canOpen(secOf[qs[i - 1].id].id);
        var last = i === qs.length - 1 || !canOpen(secOf[qs[i + 1].id].id);
        $('nextBtn').textContent = last ? (sectional() && P.sections[P.sections.length - 1].id !== S.section ? 'Save & Submit Section' : 'Save & Submit') : 'Save & Next ›';
        $('markBtn').textContent = a.m ? 'Unmark review' : 'Mark for review';
        $('clearBtn').disabled = !(a.o && a.o.length);
        $('secBtn').hidden = P.sections.length < 2;
        window.scrollTo(0, 0);
        drawSide();
    }
    function pick(n) {
        var q = qs[cur], a = ans(q), at = a.o.indexOf(n);
        if (q.type === 'multiple') { if (at >= 0) a.o.splice(at, 1); else a.o.push(n); }
        else a.o = at >= 0 ? [] : [n];
        touch(q); show(cur);
    }

    // ---------------------------------------------------------------- question list (palette)
    function counts(sid) {
        var c = { ans: 0, skip: 0, mark: 0, markans: 0, nv: 0, total: 0 };
        qs.forEach(function (q) { if (sid && secOf[q.id].id !== sid) return; c[status(q)]++; c.total++; });
        return c;
    }
    var palSec = null;
    function palette(target) {
        var sid = palSec || secOf[qs[cur].id].id, sec = P.sections.filter(function (s) { return s.id === sid; })[0], c = counts(null);
        var h = '';
        if (P.sections.length > 1) h += '<div class="m-fil secs" role="tablist">' + P.sections.map(function (s) {
            return '<button role="tab" data-sec="' + s.id + '" class="' + (s.id === sid ? 'on' : '') + '"' + (canOpen(s.id) ? '' : ' disabled') + '>' + esc(s.title) + '</button>';
        }).join('') + '</div>';
        h += '<h6>Question palette <span>' + (c.ans + c.markans) + '/' + c.total + ' answered' + (sectional() && sid === S.section ? ' · <b data-sleft>' + fmt(left) + '</b>' : '') + '</span></h6><div class="m-fil">' +
            [['all', 'All'], ['ans', 'Answered'], ['skip', 'Not answered'], ['mark', 'Marked'], ['nv', 'Not visited']].map(function (f) { return '<button data-f="' + f[0] + '" class="' + (palFilter === f[0] ? 'on' : '') + '">' + f[1] + '</button>'; }).join('') + '</div><div class="m-nums">';
        sec.questions.forEach(function (q) {
            var i = qs.indexOf(q), st = status(q);
            var show = palFilter === 'all' || (palFilter === 'ans' ? (st === 'ans' || st === 'markans') : palFilter === 'mark' ? (st === 'mark' || st === 'markans') : st === palFilter);
            h += '<button class="m-n ' + (st === 'nv' ? '' : st) + (i === cur ? ' cur' : '') + (show ? '' : ' dim') + '" data-go="' + i + '" aria-label="Question ' + q.n + ', ' + ({ nv: 'not visited', skip: 'not answered', ans: 'answered', mark: 'marked for review', markans: 'marked and answered' })[st] + '"' + (canOpen(sid) ? '' : ' disabled') + '>' + q.n + '</button>';
        });
        h += '</div><div class="m-leg"><span><i style="background:var(--ok)"></i>Answered ' + (c.ans + c.markans) + '</span><span><i style="background:#fde8e8"></i>Not answered ' + c.skip + '</span><span><i style="background:var(--mark)"></i>Marked ' + (c.mark + c.markans) + '</span><span><i style="background:#e9edf3"></i>Not visited ' + c.nv + '</span></div>' +
            '<p class="m-keys">Keys: A–D choose · ← → move · M mark · C clear</p>' +
            (sectional() && S.section !== P.sections[P.sections.length - 1].id ? '<button class="m-btn" style="width:100%;margin-top:12px" data-act="section">Submit Section</button>' : '');
        target.innerHTML = h;
    }
    function drawSide() { palette($('side')); }
    function onPalette(e) {
        var t = e.target.closest('[data-sec],[data-go],[data-act],[data-f]'); if (!t) return;
        if (t.dataset.f) { palFilter = t.dataset.f; palette(e.currentTarget.id === 'side' ? $('side') : $('palBody')); return; }
        if (t.dataset.sec) { palSec = +t.dataset.sec; palette(e.currentTarget.id === 'side' ? $('side') : $('palBody')); return; }
        if (t.dataset.go) { close('palSheet'); palSec = null; show(+t.dataset.go); return; }
        if (t.dataset.act === 'submit') { close('palSheet'); confirmSubmit(); }
        if (t.dataset.act === 'section') { close('palSheet'); confirmSection(); }
    }
    $('palBody').addEventListener('click', onPalette); $('side').addEventListener('click', onPalette);
    $('palBtn').addEventListener('click', function () { palSec = null; palette($('palBody')); open('palSheet'); });
    $('fsm').addEventListener('click', function () { setFs(-1); }); $('fsp').addEventListener('click', function () { setFs(1); });
    $('subBtn').addEventListener('click', function () { if (sectional() && S.section !== P.sections[P.sections.length - 1].id) confirmSection(); else confirmSubmit(); });

    // ---------------------------------------------------------------- sections menu
    $('secBtn').addEventListener('click', function () {
        var sid = secOf[qs[cur].id].id;
        $('secList').innerHTML = P.sections.map(function (s) {
            return '<button class="p-radio" role="radio" aria-checked="' + (s.id === sid) + '" data-s="' + s.id + '"' + (canOpen(s.id) ? '' : ' disabled') + '><i></i>' + esc(s.title) +
                (s.minutes && sectional() ? '<small style="margin-left:auto;color:var(--pv-muted)">' + (S.done.indexOf(s.id) >= 0 ? 'Submitted' : (s.id === S.section ? 'Open' : s.minutes + ' min')) + '</small>' : '') + '</button>';
        }).join('');
        open('secSheet');
    });
    $('secList').addEventListener('click', function (e) {
        var b = e.target.closest('[data-s]'); if (!b || b.disabled) return;
        close('secSheet');
        for (var i = 0; i < qs.length; i++) if (secOf[qs[i].id].id === +b.dataset.s) { show(i); break; }
    });

    // ---------------------------------------------------------------- dialogs
    function open(id) { $(id).hidden = false; var f = $(id).querySelector('button:not([disabled])'); if (f) f.focus(); }
    function close(id) { $(id).hidden = true; }
    [].forEach.call(document.querySelectorAll('.t-sheet-bg'), function (bg) {
        bg.addEventListener('click', function (e) { if (e.target === bg && bg.id !== 'dlg') close(bg.id); if (e.target.closest('[data-close]')) close(bg.id); });
    });
    document.addEventListener('keydown', function (e) {
        var openSheet = [].filter.call(document.querySelectorAll('.t-sheet-bg'), function (b) { return !b.hidden; })[0];
        if (openSheet) { if (e.key === 'Escape' && openSheet.id !== 'dlg') close(openSheet.id); return; }
        if (/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) return;
        if (e.ctrlKey || e.metaKey) return;
        var k = e.key.toLowerCase(), li = 'abcdef'.indexOf(k);
        if (e.key >= '1' && e.key <= '6' && +e.key <= qs[cur].oimg.length) pick(+e.key);
        else if (k.length === 1 && li > -1 && li < qs[cur].oimg.length) pick(li + 1);
        else if (k === 'm') markReview(); else if (k === 'c') clearAns();
        if (e.key === 'ArrowRight') next(); if (e.key === 'ArrowLeft') show(cur - 1);
    });
    function dialog(title, body, buttons) {
        $('dlgT').textContent = title; $('dlgB').innerHTML = body; $('dlgF').innerHTML = '';
        buttons.forEach(function (b) { var x = document.createElement('button'); x.className = 't-btn' + (b.pri ? ' pri' : ''); x.textContent = b.t; x.onclick = function () { if (b.keep !== true) close('dlg'); b.f && b.f(); }; $('dlgF').appendChild(x); });
        open('dlg');
    }
    function summary() {
        var rows = P.sections.map(function (s) { var c = counts(s.id); return [s.title, c.ans + c.markans, c.skip, c.mark + c.markans, c.nv, c.total]; });
        var t = counts(null); rows.push(['Total', t.ans + t.markans, t.skip, t.mark + t.markans, t.nv, t.total]);
        return '<div class="p-summary" style="margin-top:12px"><table class="t-table"><thead><tr><th>Section</th><th>Attempted</th><th>Skipped</th><th>Marked</th><th>Not visited</th><th>Total</th></tr></thead><tbody>' +
            rows.map(function (r) { return '<tr>' + r.map(function (c) { return '<td>' + esc(String(c)) + '</td>'; }).join('') + '</tr>'; }).join('') + '</tbody></table></div>';
    }
    function confirmSubmit() { dialog('Submit Test', 'Are you sure you want to submit the test? A submitted test cannot be resumed.' + summary(), [{ t: 'No' }, { t: 'Yes, submit', pri: true, f: function () { send('submit'); } }]); }
    function confirmSection() { dialog('Submit Section', 'Submit "' + esc(secOf[qs[cur].id].title) + '"? You cannot come back to this section.' + summary(), [{ t: 'No' }, { t: 'Yes', pri: true, f: function () { send('next_section'); } }]); }
    $('pauseBtn').addEventListener('click', function () { dialog('Pause Test', 'Are you sure you want to pause the test? The timer stops until you resume.' + summary(), [{ t: 'No' }, { t: 'Yes', pri: true, f: function () { send('pause'); } }]); });

    // ---------------------------------------------------------------- buttons
    function next() {
        var i = cur + 1;
        if (i >= qs.length || !canOpen(secOf[qs[i].id].id)) {
            if (sectional() && S.section !== P.sections[P.sections.length - 1].id) confirmSection(); else confirmSubmit();
            return;
        }
        show(i);
    }
    $('nextBtn').addEventListener('click', function () { save('ping'); next(); });
    $('prevBtn').addEventListener('click', function () { show(cur - 1); });
    function clearAns() { var q = qs[cur]; ans(q).o = []; touch(q); show(cur); }
    function markReview() {
        var q = qs[cur], a = ans(q), was = a.m; a.m = was ? 0 : 1; touch(q);
        if (!was) save('ping'); show(cur);
    }
    $('clearBtn').addEventListener('click', clearAns);
    $('markBtn').addEventListener('click', markReview);
    $('bmBtn').addEventListener('click', function () {
        var q = qs[cur];
        post(BMURL, { question_id: q.id }).then(function (d) { if (d.saved) BM[q.id] = 1; else delete BM[q.id]; show(cur); toast(d.saved ? 'Bookmarked to your profile' : 'Bookmark removed'); }).catch(function () { toast('Could not bookmark the question. Try again.'); });
    });
    if (P.langs.length > 1) {
        $('langBtn').hidden = false;
        $('langBtn').addEventListener('click', function () { lang = P.langs[(P.langs.indexOf(lang) + 1) % P.langs.length]; langDirty = true; toast(LN[lang] || lang); show(cur); });
    }
    $('reportBtn').addEventListener('click', function () {
        var reasons = { wrong_answer: 'Wrong answer', wrong_question: 'Wrong question', typo: 'Spelling / typing mistake', image: 'Picture missing or wrong', translation: 'Translation problem', other: 'Other' };
        dialog('Report question ' + qs[cur].n, Object.keys(reasons).map(function (k, i) { return '<label style="display:flex;gap:10px;padding:6px 0;color:var(--pv-text)"><input type="radio" name="rr" value="' + k + '"' + (i ? '' : ' checked') + '> ' + reasons[k] + '</label>'; }).join('') +
            '<textarea id="rrNote" maxlength="500" rows="2" placeholder="Tell us more (optional)" style="width:100%;margin-top:8px;border:1px solid var(--pv-border);border-radius:10px;padding:8px;background:var(--pv-surface-2);color:var(--pv-text)"></textarea>',
            [{ t: 'Cancel' }, { t: 'Send report', pri: true, f: function () {
                var r = document.querySelector('input[name="rr"]:checked');
                post(REPORT, { question_id: qs[cur].id, kind: 'report', reason: r ? r.value : 'other', note: ($('rrNote') || {}).value || '' }).then(function (j) { toast(j.message || 'Sent'); }).catch(function () { toast('Could not send. Try again.'); });
            } }]);
    });

    // ---------------------------------------------------------------- saving and the clock
    function post(url, body, keep) {
        return fetch(url, { method: 'POST', keepalive: !!keep, credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF }, body: JSON.stringify(body) })
            .then(function (r) { if (r.status === 401 || r.status === 419) { location.reload(); throw new Error('auth'); } if (!r.ok) throw new Error('fail'); return r.json(); });
    }
    function payload(action) {
        var out = {}; Object.keys(dirty).forEach(function (id) { out[id] = A[id]; });
        var body = { answers: out, q: qs[cur] ? qs[cur].id : null, action: action };
        if (langDirty) body.lang = lang;
        return body;
    }
    function save(action, keep) {
        if (busy && action === 'ping') return Promise.resolve();
        var body = payload(action), sent = dirty; dirty = {}; langDirty = false; busy = true;
        return post(SAVE, body, keep).then(apply).catch(function (e) {
            Object.keys(sent).forEach(function (k) { dirty[k] = 1; });   // keep them for the next save
            if (e.message !== 'auth' && action !== 'ping') toast('Could not save - check your connection.');
            throw e;
        }).finally(function () { busy = false; });
    }
    function send(action) {
        save(action).then(function () {
            if (action === 'pause') location.href = BACK;
        }).catch(function () {});
    }
    function apply(st) {
        var prev = S.section; S = st; left = st.remaining;
        if (st.status === 'submitted' && st.result) { ended = true; location.href = st.result; return; }
        if (st.status === 'paused') return;
        if (sectional() && st.section !== prev) {
            for (var i = 0; i < qs.length; i++) if (secOf[qs[i].id].id === st.section) { cur = -1; show(i); break; }
            toast('Now: ' + secOf[qs[cur].id].title);
        }
        drawSide();
    }
    // the clock: counts down here, the server's number wins on every save
    setInterval(function () {
        if (ended || S.status !== 'running') return;
        var q = qs[cur]; if (q) { ans(q).t = (ans(q).t || 0) + 1; }
        if (left == null) { $('clock').textContent = 'No limit'; return; }
        left = Math.max(0, left - 1);
        $('clock').textContent = fmt(left); $('clockChip').classList.toggle('low', left <= 60);
        var sl = document.querySelector('[data-sleft]'); if (sl) sl.textContent = fmt(left);
        if (left === 0) {
            ended = true;
            if (sectional() && S.section !== P.sections[P.sections.length - 1].id) {
                save('ping').then(function () {
                    ended = false;
                    dialog('Section time ended', 'The time for this section is over. Press NEXT to move to the next section.', [{ t: 'Pause Test', f: function () { send('pause'); } }, { t: 'Next', pri: true }]);
                }).catch(function () { ended = false; });
            } else {
                toast('Time is over - submitting your test');
                save('submit').catch(function () { ended = false; });
            }
        }
    }, 1000);
    $('clockChip').title = sectional() ? 'Section time left' : 'Total time left';
    setInterval(function () { if (!ended && S.status === 'running') save('ping').catch(function () {}); }, 15000);
    document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden' && !ended) save('ping', true).catch(function () {}); });
    window.addEventListener('beforeunload', function () { if (!ended && Object.keys(dirty).length) save('ping', true).catch(function () {}); });

    // ---------------------------------------------------------------- start where the student left off
    var startAt = 0, sectionFirst = -1;   // sectionFirst: first question of the current section (index 0 is a valid answer, so it is not tested as !startAt)
    for (var k = 0; k < qs.length; k++) { if (qs[k].id === D.q && canOpen(secOf[qs[k].id].id)) { sectionFirst = -2; startAt = k; break; } if (sectionFirst === -1 && canOpen(secOf[qs[k].id].id) && secOf[qs[k].id].id === S.section) sectionFirst = k; }
    if (sectionFirst >= 0) startAt = sectionFirst;
    if (!canOpen(secOf[qs[startAt].id].id)) for (k = 0; k < qs.length; k++) if (canOpen(secOf[qs[k].id].id)) { startAt = k; break; }
    show(startAt);
    $('clock').textContent = fmt(left);
})();
</script>
@endsection
