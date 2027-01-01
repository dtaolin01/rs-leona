@extends('layouts.app')
@section('title', __('Layanan'))
@section('content')
<div class="wrap page">
@include('partials.flash')
<div class="page-head"><h1>{{ __('Layanan RS Leona') }}</h1><p>{{ __('Pilih layanan untuk melihat penjelasan dan dokternya. Pemeriksaan penunjang dan paket medical check-up bisa langsung diorder.') }}</p></div>
@foreach (\App\Models\Service::CATEGORIES as $key => $label)
  @continue(! isset($groups[$key]))
  <section id="{{ $key }}" style="margin-bottom:44px;scroll-margin-top:100px">
    <h2 style="font-size:1.35rem;margin-bottom:16px">{{ __($label) }}</h2>
    <div class="polis">
      @foreach ($groups[$key] as $s)
        <a href="{{ route('layanan.show', $s) }}"><x-icon :name="$s->icon()" /><div><h3>{{ __($s->name) }}</h3><p>{{ $s->description }}</p>@if ($s->price !== null)<b class="small">mulai {{ rupiah($s->price) }}</b>@endif</div></a>
      @endforeach
    </div>
  </section>
@endforeach
</div>
@endsection
