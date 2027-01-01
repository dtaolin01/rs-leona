<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@hasSection('title')@yield('title') | @endif{{ setting('hospital_name', 'RS Leona') }}</title>
  <meta name="description" content="Jadwal dokter, janji temu online, dan layanan RS Leona.">
  <link rel="icon" href="{{ asset('img/logo.png') }}">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
  @if (app()->getLocale() === 'en')<script>window.LANG = @json(json_decode(file_get_contents(lang_path('en.json'))));</script>@endif
  <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
@include('partials.prototype')
<a class="skip" href="#isi">{{ __('Langsung ke isi') }}</a>
<div class="topbar"><div class="wrap">
  <span><b>{{ __('IGD 24 jam') }}</b> {{ setting('igd_phone') }}</span>
  <span class="right"><span>Call center {{ setting('call_center') }}</span><span class="lang" aria-label="Bahasa">@foreach (['id' => 'ID', 'en' => 'EN'] as $code => $text)<a href="{{ route('bahasa', $code) }}" @class(['on' => app()->getLocale() === $code]) @if (app()->getLocale() === $code) aria-current="true" @endif>{{ $text }}</a>@endforeach</span></span>
</div></div>
<header class="site-head"><div class="wrap">
  <a class="brand" href="{{ route('home') }}"><img src="{{ asset('img/logo.png') }}" alt="" width="44" height="44">{{ 'RS Leona' }}</a>
  <nav class="nav" id="nav" aria-label="Menu utama">
    @foreach ([['layanan', 'Layanan'], ['spesialis', 'Spesialis'], ['dokter', 'Dokter'], ['kamar', 'Kamar'], ['artikel', 'Artikel'], ['testimoni', 'Testimoni'], ['tentang', 'Tentang'], ['kontak', 'Kontak & Info']] as [$name, $label])
      <a href="{{ route($name) }}" @class(['on' => request()->routeIs($name, "$name.*")])>{{ __($label) }}</a>
    @endforeach
  </nav>
  <div class="head-actions">
    @auth('patient')
      <a class="btn line" href="{{ route('akun.reservasi.index') }}"><x-icon name="user" /><span class="hide-sm">{{ auth('patient')->user()->firstName() }}</span></a>
    @else
      <a class="btn line" href="{{ route('masuk') }}">{{ __('Masuk') }}<span class="hide-sm">{{ __('/ Daftar') }}</span></a>
    @endauth
    <a class="btn" href="{{ route('janji') }}">{{ __('Buat Janji') }}</a>
    <button class="menu-btn" data-toggle="#nav" aria-expanded="false" aria-label="Menu"><x-icon name="menu" /></button>
  </div>
</div></header>
<main id="isi">
  @yield('content')
</main>
<footer class="foot">
  <div class="wrap foot-grid">
    <div>
      <a class="brand" href="{{ route('home') }}"><img src="{{ asset('img/logo.png') }}" alt="" width="44" height="44">{{ setting('hospital_name', 'RS Leona') }}</a>
      <p>{{ setting('address') }}</p>
    </div>
    <div><b>{{ __('Layanan') }}</b><ul>
      <li><a href="{{ route('layanan') }}">{{ __('Poliklinik & penunjang') }}</a></li>
      <li><a href="{{ route('layanan') }}#mcu">Medical check-up</a></li>
      <li><a href="{{ route('kamar') }}">{{ __('Kamar rawat inap') }}</a></li>
      <li><a href="{{ route('dokter') }}">{{ __('Jadwal dokter') }}</a></li>
    </ul></div>
    <div><b>{{ __('Pasien') }}</b><ul>
      <li><a href="{{ route('janji') }}">{{ __('Buat Janji') }}</a></li>
      <li><a href="{{ route('akun.order.index') }}">{{ __('Order saya') }}</a></li>
      <li><a href="{{ route('kontak') }}#tanya">{{ __('Pertanyaan umum') }}</a></li>
      <li><a href="{{ route('ketentuan') }}">{{ __('Ketentuan & privasi') }}</a></li>
    </ul></div>
    <div><b>{{ __('Hubungi kami') }}</b><ul>
      <li>WhatsApp {{ setting('whatsapp') }}</li>
      <li>{{ setting('email') }}</li>
      <li><a href="{{ route('admin.login') }}">{{ __('Masuk sebagai admin') }}</a></li>
    </ul></div>
  </div>
  <div class="wrap foot-note">Proyek ALP Web Development, Universitas Ciputra, oleh Darren Taolin dan Beneedrick Lingadi. Bukan situs resmi RS Leona. Dokter, jadwal, harga, jam besuk, dan testimoni adalah data contoh. Foto ilustrasi dari Unsplash.</div>
</footer>
@include('partials.leona')
</body>
</html>
