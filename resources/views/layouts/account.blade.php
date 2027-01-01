@extends('layouts.app')
@section('content')
<div class="wrap page account">
  <nav class="side" aria-label="Akun">
    @foreach ([['akun.reservasi.index', 'akun.reservasi.*', 'calendar-check', 'Reservasi saya'], ['akun.order.index', 'akun.order.*', 'package', 'Order saya'], ['akun.testimoni.index', 'akun.testimoni.*', 'star', 'Testimoni saya'], ['akun.keluarga.index', 'akun.keluarga.*', 'users', 'Anggota keluarga'], ['akun.notifikasi', 'akun.notifikasi', 'bell', 'Notifikasi'], ['akun.profil', 'akun.profil', 'user', 'Profil']] as [$name, $match, $icon, $label])
      <a href="{{ route($name) }}" @class(['on' => request()->routeIs($match)])><x-icon :name="$icon" />{{ __($label) }}</a>
    @endforeach
    <form method="post" action="{{ route('keluar') }}">@csrf<button><x-icon name="log-out" />{{ __('Keluar') }}</button></form>
  </nav>
  <div>
    @include('partials.flash')
    @yield('account')
  </div>
</div>
@endsection
