@extends('layouts.account')
@section('title', __('Ubah jadwal'))
@section('account')
<a class="crumb" href="{{ route('akun.reservasi.show', $reservation->id) }}"><x-icon name="arrow-left" /> {{ __('Detail janji temu') }}</a>
<h1 style="margin-bottom:8px">{{ __('Ubah jadwal') }}</h1>
<p class="muted" style="margin-bottom:24px">{{ $reservation->schedule->doctor->name }}, {{ tanggal($reservation->reservation_date) }}, {{ $reservation->timeLabel() }}</p>
@if ($errors->any())<div class="flash error-box" role="alert"><x-icon name="triangle-alert" /> {{ $errors->first() }}</div>@endif
<form method="post" class="stack" style="gap:24px" data-slot-form="{{ $reservation->schedule->doctor_id }}" action="{{ route('akun.reservasi.reschedule', $reservation->id) }}">
  @csrf
  <div class="field"><span class="label">{{ __('Pilih tanggal') }}</span><div class="grid-dates" data-dates></div></div>
  <div class="field"><span class="label">{{ __('Pilih jam') }}</span><div class="grid-times" data-times></div></div>
  <div><button class="btn">{{ __('Simpan jadwal baru') }}</button></div>
</form>
@endsection
