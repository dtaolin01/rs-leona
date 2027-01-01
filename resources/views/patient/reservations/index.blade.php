@extends('layouts.account')
@section('title', __('Reservasi saya'))
@section('account')
<div class="head"><h1>{{ __('Reservasi saya') }}</h1><a class="btn" href="{{ route('janji') }}">{{ __('Buat Janji') }}</a></div>
@if ($reservations->isEmpty())<div class="empty"><p>{{ __('Belum ada janji temu. Pilih dokter dan jamnya, nomor antrean langsung keluar.') }}</p><a class="btn" href="{{ route('janji') }}">{{ __('Buat Janji') }}</a></div>@endif
<div class="items">
@foreach ($reservations as $r)
  <article class="item">
    <div><h3><a href="{{ route('akun.reservasi.show', $r->id) }}">{{ $r->schedule->doctor->name }}</a></h3>
      <p class="small">{{ tanggal($r->reservation_date) }}, {{ $r->timeLabel() }}</p>
      <p class="small muted">Antrean {{ $r->queue_number }}, untuk {{ $r->visitorName() }}</p></div>
    <x-badge :status="$r->status" :labels="\App\Models\Reservation::STATUSES" />
  </article>
@endforeach
</div>
{{ $reservations->links() }}
@endsection
