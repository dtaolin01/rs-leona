@extends('layouts.app')
@section('content')
<section class="hero"><div class="wrap">
  <div>
    <h1>{{ __('Layanan kesehatan yang dekat dan mudah untuk keluarga Anda') }}</h1>
    <p>{{ __(setting('tagline')) }}</p>
    <div class="row">
      <a class="btn accent" href="{{ route('janji') }}">{{ __('Buat Janji') }}</a>
      <button class="btn line" type="button" data-open-leona>{{ __('Tanya Leona AI') }}</button>
    </div>
  </div>
  @if ($photo = setting('hero_photo'))
    <img class="hero-photo" src="{{ asset($photo) }}" alt="{{ setting('hospital_name') }}">
  @else
    <div class="hero-art"><x-art /></div>
  @endif
</div></section>

<div class="wrap">
  @if (session('success'))<div style="padding-top:20px;margin-bottom:56px">@include('partials.flash')</div>@endif
  <form class="finder" action="{{ route('dokter') }}">
    <x-field name="poli" :label="__('Spesialis / poli')" :options="$specialists->pluck('name', 'id')" :placeholder="__('Semua poli')" />
    <x-field name="nama" :label="__('Nama dokter')" :placeholder="__('Ketik nama dokter')" />
    <x-field name="tanggal" :label="__('Tanggal')" type="date" min="{{ today()->toDateString() }}" />
    <button class="btn"><x-icon name="search" /> {{ __('Cari Dokter') }}</button>
  </form>

  @php $svc = $facilities->keyBy('name'); $tele = $svc['Telekonsultasi'] ?? null; @endphp
  <nav class="quick" aria-label="Akses cepat">
    <a href="{{ route('janji') }}"><x-icon name="calendar-check" />{{ __('Janji Temu Online') }}</a>
    <a href="{{ route('dokter') }}"><x-icon name="calendar-days" />{{ __('Jadwal Dokter') }}</a>
    <a href="{{ isset($svc['Laboratorium']) ? route('layanan.show', $svc['Laboratorium']) : route('layanan') }}"><x-icon name="flask-conical" />{{ __('Lab & Radiologi') }}</a>
    <a href="{{ $tele ? route('layanan.show', $tele) : route('layanan') }}"><x-icon name="video" />{{ __('Telekonsultasi') }}</a>
    <a href="{{ route('kontak') }}#penjamin"><x-icon name="shield-check" />{{ __('BPJS & Asuransi') }}</a>
    <a class="urgent" href="{{ route('kontak') }}"><x-icon name="ambulance" />{{ __('IGD & Ambulans 24 Jam') }}</a>
  </nav>
</div>

<section class="section"><div class="wrap">
  <div class="head"><h2>{{ __('Layanan & Poliklinik') }}</h2><a href="{{ route('layanan') }}">{{ __('Lihat semua layanan') }}</a></div>
  <div class="polis brief">
    @foreach ($services as $s)
      <a href="{{ route('layanan.show', $s) }}"><x-icon :name="$s->icon()" /><div><h3>{{ __($s->name) }}</h3><p>{{ $s->description }}</p></div></a>
    @endforeach
  </div>
</div></section>

<section class="section" style="padding-top:0"><div class="wrap">
  <div class="head"><h2>{{ __('Cari Dokter') }}</h2><a href="{{ route('dokter') }}">{{ __('Semua dokter') }}</a></div>
  <div class="chips" style="margin-bottom:24px">
    <button class="chip on" data-filter="" aria-pressed="true">{{ __('Semua') }}</button>
    @foreach ($specialists as $s)<button class="chip" data-filter="{{ $s->id }}" aria-pressed="false">{{ __($s->name) }}</button>@endforeach
  </div>
  <div class="docs">
    @foreach ($doctors as $d)<x-doctor-card :doctor="$d" data-doc-poli="{{ $d->specialist_id }}" :hidden="$loop->index > 3" />@endforeach
  </div>
</div></section>

@if ($facilities->isNotEmpty())
<section class="section" style="padding-top:0"><div class="wrap">
  <div class="head"><h2>{{ __('Fasilitas penunjang') }}</h2><a href="{{ route('layanan') }}#penunjang">{{ __('Semua fasilitas') }}</a></div>
  <div class="facilities">
    @foreach ($facilities as $f)
      <a href="{{ route('layanan.show', $f) }}">@if ($f->image)<img src="{{ asset($f->image) }}" alt="" loading="lazy">@endif<h3>{{ __($f->name) }}</h3></a>
    @endforeach
  </div>
</div></section>
@endif

<section class="section mist"><div class="wrap booking-band">
  <div>
    <h2>{{ __('Janji temu tanpa antre di loket') }}</h2>
    <ol class="steps">
      <li><div><b>{{ __('Pilih poli dan dokter') }}</b>{{ __('Jadwal praktik langsung terlihat.') }}</div></li>
      <li><div><b>{{ __('Pilih tanggal dan jam') }}</b>{{ __('Slot yang penuh ditandai, jadi tidak perlu menebak.') }}</div></li>
      <li><div><b>{{ __('Terima nomor antrean') }}</b>{{ __('Langsung muncul setelah konfirmasi dan tersimpan di akun Anda.') }}</div></li>
    </ol>
  </div>
  <form class="panel stack" action="{{ route('janji') }}">
    <h3>{{ __('Mulai dari dokter yang Anda tuju') }}</h3>
    <div class="field"><label for="h-doc">{{ __('Dokter') }}</label>
      <select class="input" id="h-doc" name="doctor" required>
        <option value="">{{ __('Pilih dokter') }}</option>
        @foreach ($specialists as $s)<optgroup label="Poli {{ $s->name }}">
          @foreach ($doctors->where('specialist_id', $s->id) as $d)<option value="{{ $d->id }}">{{ $d->name }}, {{ $d->scheduleSummary() }}</option>@endforeach
        </optgroup>@endforeach
      </select></div>
    <button class="btn">{{ __('Lihat tanggal kosong') }}</button>
    <p class="help">{{ __('Belum tahu harus ke dokter apa?') }} <button type="button" class="linkbtn" data-open-leona>{{ __('Ceritakan keluhan ke Leona AI') }}</button>.</p>
  </form>
</div></section>

<section class="section"><div class="wrap">
  <h2 style="margin-bottom:28px">{{ __('Info Pasien & Pengunjung') }}</h2>
  <div class="info">
    <div>
      <div class="head" style="margin-bottom:6px"><h3>{{ __('Kamar rawat inap') }}</h3><a href="{{ route('kamar') }}">{{ __('Lihat fasilitas kamar') }}</a></div>
      @include('public._beds')
      <div class="head" style="margin:36px 0 6px"><h3>{{ __('Paket medical check-up') }}</h3><a href="{{ route('layanan') }}#mcu">{{ __('Lihat isi paket') }}</a></div>
      <table class="beds">@foreach ($packages as $p)<tr><th scope="row"><a href="{{ route('layanan.show', $p) }}">{{ __($p->name) }}</a></th><td>{{ $p->price === null ? 'Hubungi kami' : 'mulai '.rupiah($p->price) }}</td></tr>@endforeach</table>
    </div>
    <div>
      <div class="info-item"><h3>{{ __('Jam besuk') }}</h3>
        <div class="hours"><span>{{ __('Siang') }}<b>{{ setting('visiting_noon') }}</b></span><span>{{ __('Sore') }}<b>{{ setting('visiting_evening') }}</b></span></div>
        <p class="muted">{{ setting('visiting_rules') }}</p></div>
      <div class="info-item"><h3>{{ __('BPJS & asuransi rekanan') }}</h3>
        @include('public._partners')
        <a href="{{ route('kontak') }}#penjamin">{{ __('Dokumen yang perlu dibawa') }}</a></div>
    </div>
  </div>
</div></section>

@if ($testimonials->isNotEmpty())
<section class="section mist"><div class="wrap">
  <div class="head"><h2>{{ __('Cerita pasien') }}</h2><a href="{{ route('testimoni') }}">{{ __('Semua testimoni') }}</a></div>
  <div class="quotes">@foreach ($testimonials as $t)@include('public._quote')@endforeach</div>
</div></section>
@endif

@if ($articles->isNotEmpty())
<section class="section"><div class="wrap">
  <div class="head"><h2>{{ __('Artikel & Promo Kesehatan') }}</h2><a href="{{ route('artikel') }}">{{ __('Semua artikel') }}</a></div>
  <div class="lead-articles">@foreach ($articles as $a)@include('public._article')@endforeach</div>
</div></section>
@endif

<section class="section" style="padding-top:0"><div class="wrap contact">
  @include('public._map')
  <div>@include('public._contact')</div>
</div></section>
@endsection
