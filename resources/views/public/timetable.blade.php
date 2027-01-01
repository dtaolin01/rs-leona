@extends('layouts.app')
@section('title', __('Jadwal dokter'))
@section('content')
@php $today = \App\Models\DoctorSchedule::DAYS[today()->dayOfWeekIso - 1]; @endphp
<div class="wrap page">
  <div class="page-head row between"><div class="stack" style="gap:8px"><h1>{{ __('Jadwal mingguan dokter') }}</h1><p>{{ __('Jam praktik bisa berubah saat dokter cuti. Tanggal kosong terlihat saat Anda membuat janji.') }}</p></div>
    <button type="button" class="btn line" data-print><x-icon name="printer" /> <span>{{ __('Cetak') }}</span></button></div>
  <div class="chips no-print" style="margin-bottom:24px">@foreach ($specialists as $s)<a class="chip" href="#poli-{{ $s->id }}">{{ __($s->name) }}</a>@endforeach</div>
  <div class="scroll"><table class="table timetable">
    <thead><tr><th>{{ ucfirst(__('dokter')) }}</th>@foreach ($days as $day)<th @class(['today' => $day === $today])>{{ __(ucfirst($day)) }}</th>@endforeach</tr></thead>
    @foreach ($specialists as $s)
    <tbody id="poli-{{ $s->id }}" style="scroll-margin-top:90px">
      <tr class="poli-row"><th colspan="{{ count($days) + 1 }}">{{ __('Poli :name', ['name' => __($s->name)]) }}</th></tr>
      @foreach ($s->doctors as $d)
      <tr><th scope="row"><a href="{{ route('dokter.show', $d) }}">{{ $d->name }}</a></th>
        @foreach ($days as $day)<td @class(['today' => $day === $today])>@forelse ($d->schedules->where('is_active', true)->where('day', $day)->sortBy('start_time') as $x)<div>{{ $x->hours() }}</div>@empty<span class="muted">–</span>@endforelse</td>@endforeach</tr>
      @endforeach
    </tbody>
    @endforeach
  </table></div>
</div>
@endsection
