@extends('layouts.kpsc-app')
@extends('kpsc.section')
@section('title', $title)
@section('styles')
    @include('kpsc.hub.styles')
    @endsection
@section('content')
<div class="page-content-wrapper"><div class="container"><div class="bk-wrap">
    <a href="{{ url('my-account') }}" class="small"><i class="bi bi-arrow-left"></i> My profile</a>
    <h1><i class="bi bi-bookmark-star-fill" style="color:var(--pv-brand)"></i> Saved questions <span class="small text-muted bkCount">{{ $count }}</span></h1>
    <p class="small text-muted">Questions you saved while taking an exam or reading its solutions.</p>
    @include('kpsc.mcq._saved')
</div></div></div>
@endsection
