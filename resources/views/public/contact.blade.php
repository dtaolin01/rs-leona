@extends('layouts.app')
@section('title', __('Kontak & Info Pasien'))
@section('content')
<div class="wrap page">
@include('partials.flash')
<h1 class="page-head">{{ __('Kontak & Info Pasien') }}</h1>
<div class="contact">@include('public._map')<div>@include('public._contact')</div></div>
<div class="info" style="margin-top:64px;grid-template-columns:repeat(auto-fit,minmax(min(320px,100%),1fr))">
  <section><h2 style="margin-bottom:16px">{{ __('Jam besuk') }}</h2>
    <div class="hours"><span>{{ __('Siang') }}<b>{{ setting('visiting_noon') }}</b></span><span>{{ __('Sore') }}<b>{{ setting('visiting_evening') }}</b></span></div>
    <p class="muted">{{ setting('visiting_rules') }}</p></section>
  <section id="penjamin" style="scroll-margin-top:100px"><h2 style="margin-bottom:16px">{{ __('BPJS & asuransi') }}</h2>
    @include('public._partners')
    <p style="margin-top:14px"><b>BPJS rawat jalan:</b> kartu BPJS, KTP, dan surat rujukan dari faskes 1.</p>
    <p style="margin-top:8px"><b>Asuransi lain:</b> kartu peserta atau nomor polis dan KTP.</p></section>
</div>
<section id="tanya" style="margin-top:64px;scroll-margin-top:100px"><h2 style="margin-bottom:12px">{{ __('Pertanyaan umum') }}</h2>
  @foreach ($faqs->filter(fn ($f) => str_ends_with($f->question, '?')) as $f)<details><summary>{{ $f->question }}</summary><p>{{ \App\Models\HospitalSetting::fillText($f->answer) }}</p></details>@endforeach
</section>
</div>
@endsection
