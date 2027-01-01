@extends('layouts.app')
@section('title', $service->name)
@section('content')
<div class="wrap page">
@include('partials.flash')
<a class="crumb" href="{{ route('layanan') }}"><x-icon name="arrow-left" /> {{ __('Semua layanan') }}</a>
<div class="two">
  <div>
    <div class="page-head"><h1>{{ __($service->name) }}</h1><p>{{ __(\App\Models\Service::CATEGORIES[$service->category]) }}</p></div>
    @if ($service->image)<img src="{{ asset($service->image) }}" alt="" class="photo" style="margin-bottom:24px">@endif
    <div class="prose">@foreach (preg_split('/\R{2,}/', $service->description) as $p)<p>{{ $p }}</p>@endforeach</div>
  </div>
  <aside class="panel stack">
    @if ($service->price !== null)<div><span class="muted small">{{ __('Harga mulai') }}</span><br><b style="font-size:1.7rem;color:var(--navy)">{{ rupiah($service->price) }}</b></div>@endif
    @if ($service->canBeOrdered())
      <a class="btn wide" href="{{ route('order.create', $service) }}">{{ __('Order layanan') }}</a>
      <p class="help">{{ __('Pembayaran dilakukan di kasir rumah sakit, bukan di website.') }}</p>
    @elseif ($service->category === 'poliklinik')
      <a class="btn wide" href="{{ route('janji', ['poli' => $service->specialist_id]) }}">{{ __('Buat Janji') }}</a>
      <p class="help">{{ __('Pilih dokter dan jam kunjungan. Nomor antrean langsung keluar.') }}</p>
    @elseif ($service->category === 'rawat_inap')
      <a class="btn wide" href="{{ route('kamar') }}">{{ __('Cek ketersediaan kamar') }}</a>
    @elseif ($service->category === 'igd')
      <div><span class="muted small">{{ __('Telepon IGD') }}</span><br><b style="font-size:1.3rem;color:var(--navy)">{{ setting('igd_phone') }}</b></div>
      <p class="help">{{ __('Untuk keadaan darurat, langsung datang atau hubungi ambulans 119.') }}</p>
    @else
      <div><span class="muted small">Call center</span><br><b style="font-size:1.3rem;color:var(--navy)">{{ setting('call_center') }}</b></div>
    @endif
  </aside>
</div>
@if ($doctors->isNotEmpty())
  <h2 style="margin:56px 0 24px">{{ __('Dokter di layanan ini') }}</h2>
  <div class="docs">@foreach ($doctors as $d)<x-doctor-card :doctor="$d" />@endforeach</div>
@endif
</div>
@endsection
