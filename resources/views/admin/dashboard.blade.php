@extends('layouts.admin')
@section('title', 'Dashboard')
@section('content')
<h1 style="margin-bottom:22px">{{ tanggal(now()) }}</h1>
<div class="stats">@foreach ($stats as [$label, $value, $name, $query])<a href="{{ route($name, $query) }}"><b>{{ $value }}</b>{{ $label }}</a>@endforeach</div>
<div class="two" style="gap:40px">
  <section><h2 style="font-size:1.2rem;margin-bottom:18px">Janji temu 7 hari ke depan</h2>
    @php $max = max(1, $week->max('total')); @endphp
    <div class="week">@foreach ($week as $d)<div><span>{{ $d['total'] }}<i style="height:{{ round($d['total'] / $max * 120) }}px"></i></span>{{ $d['label'] }}</div>@endforeach</div></section>
  <section><h2 style="font-size:1.2rem;margin-bottom:10px">Perlu ditindaklanjuti</h2>
    <div class="items">@foreach ($todo as [$label, $count, $url])<a class="item" style="text-decoration:none;padding:12px 0" href="{{ $url }}"><span>{{ ucfirst($label) }}</span><span class="badge {{ $count ? 'menunggu' : 'ok' }}">{{ $count }}</span></a>@endforeach</div></section>
</div>
<h2 style="font-size:1.2rem;margin:36px 0 10px">Pasien hari ini</h2>
@if ($today->isEmpty())<p class="empty">Tidak ada janji temu hari ini.</p>@else @include('admin.reservations._table', ['reservations' => $today]) @endif
@endsection
