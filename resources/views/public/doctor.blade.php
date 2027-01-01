@extends('layouts.app')
@section('title', $doctor->name)
@section('content')
<div class="wrap page">
@include('partials.flash')
<a class="crumb" href="{{ route('dokter') }}"><x-icon name="arrow-left" /> {{ __('Semua dokter') }}</a>
<div class="profile">
  <x-portrait :doctor="$doctor" />
  <div class="stack">
    <div><h1>{{ $doctor->name }}</h1><p style="margin-top:8px"><a href="{{ route('spesialis.show', $doctor->specialist) }}">Spesialis {{ $doctor->specialist->name }}</a>@if ($rating), nilai pasien {{ number_format($rating, 1, ',') }} dari 5 @endif</p></div>
    @if ($doctor->bio)<p class="prose">{{ $doctor->bio }}</p>@endif
    @if ($doctor->sip_number !== '-')<p class="small muted">Nomor SIP: {{ $doctor->sip_number }}</p>@endif
    <h2 style="font-size:1.3rem;margin-top:14px">{{ __('Jadwal praktik') }}</h2>
    <table class="table"><thead><tr><th>{{ __('Hari') }}</th><th>{{ __('Jam') }}</th><th>{{ __('Kuota') }}</th></tr></thead><tbody>
      @forelse ($schedules as $s)<tr><td><b>{{ __(ucfirst($s->day)) }}</b></td><td>{{ $s->hours() }}</td><td>{{ $s->quota }} pasien</td></tr>@empty<tr><td colspan="3">{{ __('Jadwal belum tersedia.') }}</td></tr>@endforelse
    </tbody></table>
    @foreach ($leaves as $l)<div class="flash" style="margin:0"><x-icon name="calendar-off" /> Tidak praktik {{ tanggal($l->start_date, 'D MMMM') }} sampai {{ tanggal($l->end_date, 'D MMMM YYYY') }}.</div>@endforeach
    <div><a class="btn" href="{{ route('janji', ['doctor' => $doctor->id]) }}">{{ __('Buat Janji') }}</a></div>
  </div>
</div>
@if ($testimonials->isNotEmpty())
  <h2 style="margin:56px 0 24px">{{ __('Kata pasien') }}</h2>
  <div class="quotes">@foreach ($testimonials as $t)@include('public._quote')@endforeach</div>
@endif
</div>
@endsection
