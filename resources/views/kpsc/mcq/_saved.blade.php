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
    </style>
<div class="bk-wrap" style="padding:0">
@php
    $exOpts = collect($groups)->flatMap(fn ($g) => $g['items'])->unique('exam_id')->pluck('exam', 'exam_id');
@endphp
<div class="bk-tools">
    <select class="bk-sel" data-f="date" aria-label="Filter by date"><option value="">All dates</option>@foreach ($groups as $g)<option value="{{ $g['date'] }}">{{ $g['label'] }}</option>@endforeach</select>
    <select class="bk-sel" data-f="exam" aria-label="Filter by exam"><option value="">All exams</option>@foreach ($exOpts as $id => $t)<option value="{{ $id }}">{{ $t }}</option>@endforeach</select>
    <label class="bk-rev"><input type="checkbox" class="bkRev"> Revision mode <small>(hide answers)</small></label>
</div>
    @forelse ($groups as $g)
    <section class="bk-day" data-date="{{ $g['date'] }}">
        <div class="bk-ex"><i class="bi bi-calendar3"></i> {{ $g['label'] }} <span class="small text-muted">· {{ count($g['items']) }}</span></div>
        @foreach ($g['items'] as $it)
            <div class="bk-card" id="bk{{ $it['id'] }}" data-exam="{{ $it['exam_id'] }}">
                <div class="small fw-bold mb-1" style="color:var(--pv-brand)">{{ $it['exam'] }}</div>
                <div class="bk-q">{!! $it['q'] !!}</div>
                @foreach ($it['o'] as $k => $o)
                    <div class="bk-o {{ $k === $it['correct'] ? 'right' : '' }}"><span class="l">{{ ['', 'A', 'B', 'C', 'D'][$k] }}</span><span>{!! $o !!}</span>@if ($k === $it['correct'])<span class="ms-auto small" style="color:#0a8f5b;font-weight:800">Correct answer</span>@endif</div>
                @endforeach
                @if (trim(strip_tags($it['notes'])) !== '')<div class="bk-note"><b>Solution / Notes</b><br>{!! $it['notes'] !!}</div>@endif
                <button type="button" class="bk-rm-lite bk-show" data-reveal>Show answer</button> <button type="button" class="bk-rm" data-q="{{ $it['id'] }}" data-exam="{{ $it['exam_id'] }}"><i class="bi bi-bookmark-x"></i> Remove</button>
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
    fetch(@json(url('kpsc/mcq')) + '/' + b.dataset.exam + '/bookmark', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) }, body: JSON.stringify({ question_id: +b.dataset.q }) })
        .then(function (r) { return r.json(); }).then(function (d) {
            if (d.saved) return;   // it was removed elsewhere and this toggled it back on: leave the card
            var card = document.getElementById('bk' + b.dataset.q), day = card.closest('.bk-day'); card.remove(); if (day && !day.querySelector('.bk-card')) day.remove(); [].forEach.call(document.querySelectorAll('.bkCount'), function (n) { n.textContent = d.count; });
        });
});
document.addEventListener('change', function (e) {
    var wrap = e.target.closest('.bk-wrap'); if (!wrap) return;
    if (e.target.classList.contains('bkRev')) wrap.classList.toggle('rev', e.target.checked);
    if (e.target.classList.contains('bk-sel')) {
        var d = wrap.querySelector('[data-f=date]').value, x = wrap.querySelector('[data-f=exam]').value;
        [].forEach.call(wrap.querySelectorAll('.bk-card'), function (c) { c.hidden = !!x && c.dataset.exam !== x; });
        [].forEach.call(wrap.querySelectorAll('.bk-day'), function (s) { s.hidden = (!!d && s.dataset.date !== d) || !s.querySelector('.bk-card:not([hidden])'); });
    }
});
document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-reveal]'); if (b) b.closest('.bk-card').classList.toggle('show');
});
</script>
