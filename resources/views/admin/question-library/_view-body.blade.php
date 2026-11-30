@php
    $imgUrl = fn ($p) => $p ? asset('storage/' . $p) : null;
    $optImgs = $item->option_images ?? [];
    $correctNums = $item->correctList();
    $rich = fn ($v) => $item->is_rich ? \App\Support\SafeHtml::clean($v) : nl2br(e((string) $v));
@endphp
<div id="qv-{{ $item->id }}" class="d-none">
    <div class="small text-muted mb-2">{{ $item->typeLabel() }}{{ $item->difficulty ? ' · ' . ucfirst($item->difficulty) : '' }} · Answer: <strong>{{ $item->answerLabel() }}</strong></div>
    @foreach ($item->texts as $tx)
        <div class="{{ !$loop->last ? 'mb-4 pb-3 border-bottom' : '' }}">
            @if ($item->texts->count() > 1)<span class="badge bg-light text-dark border mb-2">{{ strtoupper($tx->lang) }}</span>@endif
            <div class="mb-2">{!! $rich($tx->question) !!}</div>
            @if ($loop->first && $item->question_image)<div class="mb-2"><img src="{{ $imgUrl($item->question_image) }}" alt="" style="max-height:160px;max-width:100%" class="border rounded"></div>@endif
            @foreach ($tx->options() as $n => $text)
                @continue(($text === null || $text === '') && empty($optImgs[$n]))
                @php $isRight = in_array($n, $correctNums, true); @endphp
                <div class="d-flex align-items-start gap-2 border rounded p-2 mb-1 {{ $isRight ? 'border-success bg-success bg-opacity-10' : '' }}">
                    <strong>{{ chr(64 + $n) }}.</strong>
                    <div class="flex-grow-1">
                        {!! $rich($text) !!}
                        @if (!empty($optImgs[$n]))<div><img src="{{ $imgUrl($optImgs[$n]) }}" alt="" style="max-height:80px" class="border rounded mt-1"></div>@endif
                    </div>
                    @if ($isRight)<i class="bi bi-check-circle-fill text-success"></i>@endif
                </div>
            @endforeach
        </div>
    @endforeach
</div>
