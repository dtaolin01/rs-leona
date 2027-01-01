@extends('layouts.app')
@section('title', __('Verifikasi nomor'))
@section('content')
<div class="wrap auth">
  @include('patient._auth-side')
  <div class="panel stack">
    @include('partials.flash')
    <div><h1 style="font-size:1.5rem">{{ __('Verifikasi nomor') }}</h1><p class="muted">{{ __('Masukkan 6 digit kode untuk nomor :phone. Berlaku :min menit.', ['phone' => $patient->phone, 'min' => config('leona.otp_minutes')]) }}</p></div>
    @if ($demoCode)<p class="demo-code">{{ __('Mode demo: WhatsApp belum tersambung, jadi kodenya tampil di sini.') }} <b>{{ $demoCode }}</b></p>@endif
    <form method="post" action="{{ route('otp') }}" class="stack">
      @csrf
      <input type="hidden" name="code" id="otp-code">
      <div class="otp">@for ($i = 1; $i <= 6; $i++)<input class="input {{ $errors->has('code') ? 'bad' : '' }}" inputmode="numeric" autocomplete="{{ $i === 1 ? 'one-time-code' : 'off' }}" aria-label="Digit {{ $i }}">@endfor</div>
      @error('code')<p class="error" role="alert">{{ $message }}</p>@enderror
      <button class="btn wide">{{ __('Verifikasi & lanjut') }}</button>
    </form>
    <form method="post" action="{{ route('otp.resend') }}" class="small muted">@csrf Tidak menerima kode? <button class="linkbtn" id="resend" data-wait="{{ \Illuminate\Support\Facades\RateLimiter::availableIn("otp-send:{$patient->id}") }}">{{ __('Kirim ulang') }}</button></form>
    <a class="small" href="{{ route('masuk') }}">{{ __('Ubah nomor') }}</a>
  </div>
</div>
@endsection
