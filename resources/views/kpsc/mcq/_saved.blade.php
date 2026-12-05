<style>
        .bk-wrap { max-width:760px; margin:0 auto; padding:14px 0 24px; }
        .bk-wrap h1 { font-size:1.3rem; font-weight:800; color:var(--pv-text); margin:0 0 4px; }
        .bk-ex { margin:20px 0 8px; font-weight:800; color:var(--pv-text); font-size:1rem; }
        .bk-card { background:var(--pv-surface); border:1px solid var(--pv-border); border-radius:16px; padding:14px; margin-bottom:10px; color:var(--pv-text); }
        .bk-q { line-height:1.6; margin-bottom:10px; overflow-wrap:anywhere; background:#eceef2; border-radius:12px; padding:10px 12px; } .bk-q img, .bk-o img { max-width:100%; height:auto; }
        .bk-o { display:flex; gap:10px; border:2px solid var(--pv-border); border-radius:12px; padding:9px 12px; margin-bottom:6px; background:#eceef2; }
        .bk-o.right { border-color:#0a8f5b; background:rgba(10,143,91,.1); } .bk-o .l { font-weight:800; }
        .bk-note { border-radius:12px; background:#eaf3ff; color:#12315c; padding:10px 12px; margin-top:8px; font-size:.9rem; }
        .bk-rm { border:1px solid var(--pv-border); background:var(--pv-surface); color:#e5484d; border-radius:10px; padding:6px 12px; font-weight:700; font-size:.82rem; margin-top:8px; cursor:pointer; }
        [data-theme="dark"] .bk-q, [data-theme="dark"] .bk-o { background:var(--pv-surface-2); } [data-theme="dark"] .bk-o.right { background:rgba(10,143,91,.18); } [data-theme="dark"] .bk-note { background:#16273f; color:#cfe0ff; }
            .bk-tools { display:flex; gap:10px; align-items:center; flex-wrap:wrap; margin:8px 0; } .bk-sel { border:1px solid var(--pv-border); background:var(--pv-surface-2); color:var(--pv-text); border-radius:10px; padding:7px 10px; font-size:.88rem; max-width:100%; }
        .bk-rev { font-size:.85rem; font-weight:700; color:var(--pv-text); display:flex; gap:6px; align-items:center; } .bk-rev small { color:var(--pv-muted); font-weight:500; }
        .bk-wrap.rev .bk-o.right { border-color:var(--pv-border); background:#eceef2; } .bk-wrap.rev .bk-o.right .ms-auto, .bk-wrap.rev .bk-note { display:none; }
        .bk-wrap.rev .bk-card.show .bk-o.right { border-color:#0a8f5b; background:rgba(10,143,91,.1); } .bk-wrap.rev .bk-card.show .bk-o.right .ms-auto, .bk-wrap.rev .bk-card.show .bk-note { display:block; }
        .bk-rm-lite { border:1px solid var(--pv-border); background:var(--pv-surface); color:var(--pv-brand); border-radius:10px; padding:6px 12px; font-weight:700; font-size:.82rem; margin-top:8px; cursor:pointer; } .bk-show { display:none; } .bk-wrap.rev .bk-show { display:inline-block; }
            .bk-tabs { display:flex; gap:8px; overflow-x:auto; padding:4px 0 8px; } .bk-tab { flex:none; border:1px solid var(--pv-border); background:var(--pv-surface); color:var(--pv-text); border-radius:12px; padding:7px 14px; font-weight:700; font-size:.85rem; cursor:pointer; } .bk-tab span { color:var(--pv-muted); font-weight:600; margin-left:4px; }
        .bk-tab.on { background:var(--pv-brand); border-color:var(--pv-brand); color:#fff; } .bk-tab.on span { color:rgba(255,255,255,.85); }
    </style>
<div class="bk-wrap" style="padding:0">
@php
    $exOpts = collect($groups)->flatMap(fn ($g) => $g['items'])->unique('exam_id')->pluck('exam', 'exam_id');
@endphp
<div class="bk-tabs" role="tablist">@foreach ($groups as $g)<button type="button" role="tab" class="bk-tab{{ $loop->first ? ' on' : '' }}" data-date="{{ $g['date'] }}">{{ $g['label'] }} <span>{{ count($g['items']) }}</span></button>@endforeach</div>
<div class="bk-tools">
    <select class="bk-sel" data-f="exam" aria-label="Filter by exam"><option value="">All exams</option>@foreach ($exOpts as $id => $t)<option value="{{ $id }}">{{ $t }}</option>@endforeach</select>
    <label class="bk-rev"><input type="checkbox" class="bkRev"> Revision mode <small>(hide answers)</small></label>
</div>
    @forelse ($groups as $g)
    <section class="bk-day" data-date="{{ $g['date'] }}"@if (!$loop->first) hidden @endif>
        @foreach ($g['items'] as $it)
            <div class="bk-card" id="bk{{ ($it['kind'] ?? '') === 'test' ? 't' : '' }}{{ $it['id'] }}" data-exam="{{ $it['exam_id'] }}">
                <div class="small fw-bold mb-1" style="color:var(--pv-brand)">{{ $it['exam'] }}</div>
                <div class="bk-q">{!! $it['q'] !!}</div>
                @foreach ($it['o'] as $k => $o)
                    <div class="bk-o {{ $k === $it['correct'] ? 'right' : '' }}"><span class="l">{{ chr(64 + $k) }}</span><span>{!! $o !!}</span>@if ($k === $it['correct'])<span class="ms-auto small" style="color:#0a8f5b;font-weight:800">Correct answer</span>@endif</div>
                @endforeach
                @if (trim(strip_tags($it['notes'])) !== '')<div class="bk-note"><b>Solution / Notes</b><br>{!! $it['notes'] !!}</div>@endif
                <button type="button" class="bk-rm-lite bk-show" data-reveal>Show answer</button> <button type="button" class="bk-rm" data-q="{{ $it['id'] }}" data-kind="{{ $it['kind'] ?? 'mcq' }}" data-exam="{{ $it['exam_id'] }}"><i class="bi bi-bookmark-x"></i> Remove</button>
            </div>
        @endforeach
    </section>
    @empty
        <div class="hb-note"><i class="bi bi-bookmark"></i><span class="sp">Nothing saved yet. Tap <b>☆ Save</b> on a question during an exam, or on the Solutions tab of a result.</span></div>
    @endforelse
</div>
<script>
document.addEventListener('click', function (e) {
    var b = e.target.closest('.bk-rm'); if (!b) return;
    fetch((b.dataset.kind === 'test' ? @json(url('tests')) : @json(url('kpsc/mcq'))) + '/' + b.dataset.exam + '/bookmark', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) }, body: JSON.stringify({ question_id: +b.dataset.q }) })
        .then(function (r) { return r.json(); }).then(function (d) {
            if (d.saved) return;   // it was removed elsewhere and this toggled it back on: leave the card
            var card = document.getElementById('bk' + (b.dataset.kind === 'test' ? 't' : '') + b.dataset.q), day = card.closest('.bk-day'); card.remove(); if (day && !day.querySelector('.bk-card')) { var tb = document.querySelector('.bk-tab[data-date="' + day.dataset.date + '"]'); day.remove(); if (tb) { var nx = tb.nextElementSibling || tb.previousElementSibling; tb.remove(); if (nx) nx.click(); } } [].forEach.call(document.querySelectorAll('.bkCount'), function (n) { n.textContent = d.count; });
        });
});
document.addEventListener('change', function (e) {
    var wrap = e.target.closest('.bk-wrap'); if (!wrap) return;
    if (e.target.classList.contains('bkRev')) wrap.classList.toggle('rev', e.target.checked);
    if (e.target.classList.contains('bk-sel')) {
        var x = wrap.querySelector('[data-f=exam]').value;
        [].forEach.call(wrap.querySelectorAll('.bk-card'), function (c) { c.hidden = !!x && c.dataset.exam !== x; });
    }
});
        [].forEach.call(wrap.querySelectorAll('.bk-day'), function (s) { s.hidden = (!!d && s.dataset.date !== d) || !s.querySelector('.bk-card:not([hidden])'); });
    }
});
document.addEventListener('click', function (e) {
    var t = e.target.closest('.bk-tab');
    if (t) {
        var w = t.closest('.bk-wrap');
        [].forEach.call(w.querySelectorAll('.bk-tab'), function (n) { n.classList.toggle('on', n === t); });
        [].forEach.call(w.querySelectorAll('.bk-day'), function (d) { d.hidden = d.dataset.date !== t.dataset.date; });
        return;
    }
    var b = e.target.closest('[data-reveal]'); if (b) b.closest('.bk-card').classList.toggle('show');
});
</script>
