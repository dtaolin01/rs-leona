@extends('layouts.account')
@section('title', 'Janji temu '.$reservation->queue_number)
@section('account')
<a class="crumb" href="{{ route('akun.reservasi.index') }}"><x-icon name="arrow-left" /> {{ __('Reservasi saya') }}</a>
<div class="ticket">
  <div class="no">{{ __('Nomor antrean') }}<b>{{ $reservation->queue_number }}</b></div>
  <div><h2>{{ session('booked') ? __('Janji temu berhasil dibuat') : $reservation->schedule->doctor->name }}</h2>
    <p>{{ tanggal($reservation->reservation_date) }}, {{ $reservation->timeLabel() }}. @if ($reservation->canBeCancelled()){{ __('Harap datang 30 menit lebih awal untuk registrasi ulang.') }}@endif</p></div>
</div>
<div class="head" style="align-items:center"><h1 style="font-size:1.5rem">{{ __('Detail janji temu') }}</h1><x-badge :status="$reservation->status" :labels="\App\Models\Reservation::STATUSES" /></div>
<dl class="dl side">
  <div><dt>{{ ucfirst(__('dokter')) }}</dt><dd>{{ $reservation->schedule->doctor->name }}</dd></div>
  <div><dt>{{ __('Poli') }}</dt><dd>{{ __($reservation->schedule->doctor->specialist->name) }}</dd></div>
  <div><dt>{{ ucfirst(__('pasien')) }}</dt><dd>{{ $reservation->visitorName() }}</dd></div>
  <div><dt>{{ __('Penjamin') }}</dt><dd>{{ $reservation->insurancePartner?->name ?? __('Umum / pribadi') }}{{ $reservation->policy_number ? ', nomor berakhiran '.substr($reservation->policy_number, -4) : '' }}</dd></div>
  <div><dt>{{ __('Keluhan') }}</dt><dd>{{ $reservation->complaint ?: '–' }}</dd></div>
  <div><dt>{{ __('Pembayaran') }}</dt><dd>@if ($reservation->payment){{ rupiah($reservation->payment->amount) }}, {{ strtolower(__(\App\Models\Payment::STATUSES[$reservation->payment->status])) }}@else {{ __('Dicatat kasir setelah pemeriksaan') }} @endif</dd></div>
</dl>
@if ($reservation->guarantor === 'bpjs' && $reservation->canBeCancelled())<div class="flash" style="margin-top:20px"><x-icon name="info" /> Bawa kartu BPJS, KTP, dan surat rujukan dari faskes 1.</div>@endif
@if ($reservation->canBeCancelled())
<div class="row" style="margin-top:24px">
  <a class="btn line" href="{{ route('akun.reservasi.calendar', $reservation->id) }}"><x-icon name="calendar-plus" /> <span>{{ __('Tambah ke kalender') }}</span></a>
  <a class="btn line" href="{{ route('akun.reservasi.reschedule', $reservation->id) }}"><x-icon name="calendar-days" /> <span>{{ __('Ubah jadwal') }}</span></a>
  <button type="button" class="btn line" data-print><x-icon name="printer" /> <span>{{ __('Cetak') }}</span></button>
  <form method="post" action="{{ route('akun.reservasi.cancel', $reservation->id) }}" data-confirm="Batalkan janji temu ini? Slotnya akan dibuka untuk pasien lain.">@csrf<button class="btn danger">{{ __('Batalkan janji temu') }}</button></form>
</div>
@elseif ($reservation->status === 'selesai')<a class="btn line" style="margin-top:24px" href="{{ route('akun.testimoni.create') }}">{{ __('Tulis testimoni') }}</a>
@endif
@endsection
