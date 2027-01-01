@extends('layouts.app')
@section('title', $tab === 'masuk' ? 'Masuk' : 'Daftar')
@section('content')
<div class="wrap auth">
  @include('patient._auth-side')
  <div class="panel">
    <nav class="tabs" aria-label="Masuk atau daftar">
      <a href="{{ route('masuk') }}" @class(['on' => $tab === 'masuk']) @if ($tab === 'masuk') aria-current="page" @endif>{{ __('Masuk') }}</a>
      <a href="{{ route('daftar') }}" @class(['on' => $tab === 'daftar']) @if ($tab === 'daftar') aria-current="page" @endif>{{ __('Daftar') }}</a>
    </nav>
    @include('partials.flash')
    <form method="post" action="{{ route($tab) }}" class="stack">
      @csrf
      @if ($tab === 'masuk')
        <div><h1 style="font-size:1.5rem">{{ __('Masuk') }}</h1><p class="muted small">{{ __('Pakai nomor telepon yang terdaftar.') }}</p></div>
        <x-field name="phone" :label="__('Nomor telepon / WhatsApp')" type="tel" inputmode="tel" autocomplete="tel" placeholder="08xx xxxx xxxx" required autofocus />
        @if (config('leona.prototype') && config('leona.otp_demo'))<p class="help">{{ __('Ingin mencoba? Masuk dengan nomor contoh :phone.', ['phone' => '080000000001']) }}</p>@endif
        <button class="btn wide">{{ __('Kirim kode OTP') }}</button>
        <p class="small muted">{{ __('Belum punya akun?') }} <a href="{{ route('daftar') }}">{{ __('Daftar') }}</a></p>
      @else
        <div><h1 style="font-size:1.5rem">{{ __('Daftar akun baru') }}</h1><p class="muted small">{{ __('Isi sesuai KTP.') }}</p></div>
        <x-field name="full_name" :label="__('Nama lengkap')" autocomplete="name" :placeholder="__('Sesuai KTP')" required />
        <x-field name="phone" :label="__('Nomor telepon / WhatsApp')" type="tel" inputmode="tel" autocomplete="tel" placeholder="08xx xxxx xxxx" :help="__('Kode verifikasi (OTP) dikirim ke nomor ini.')" required />
        <x-field name="address" :label="__('Alamat')" type="textarea" autocomplete="street-address" :placeholder="__('Jalan, RT/RW, kelurahan, kota')" required />
        <x-field name="nik" label="NIK" inputmode="numeric" maxlength="16" pattern="[0-9]{16}" title="16 digit angka" :placeholder="__('16 digit NIK')" required />
        <div><label class="check"><input type="checkbox" name="terms" value="1" required @checked(old('terms'))><span>Saya setuju dengan <a href="{{ route('ketentuan') }}" target="_blank">ketentuan dan kebijakan privasi</a>.</span></label>@error('terms')<p class="error">{{ $message }}</p>@enderror</div>
        <button class="btn wide">{{ __('Daftar') }}</button>
        <p class="small muted">{{ __('Sudah punya akun?') }} <a href="{{ route('masuk') }}">{{ __('Masuk') }}</a></p>
      @endif
    </form>
  </div>
</div>
@endsection
