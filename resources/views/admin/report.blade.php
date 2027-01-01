@extends('layouts.admin')
@section('title', 'Laporan')
@section('content')
@php $query = ['dari' => $from->toDateString(), 'sampai' => $to->toDateString()]; @endphp
<div class="head"><h1>Laporan</h1><div class="row no-print">
  <a class="btn line sm" href="{{ route('admin.laporan.export', ['reservasi'] + $query) }}"><x-icon name="download" /> CSV reservasi</a>
  <a class="btn line sm" href="{{ route('admin.laporan.export', ['order'] + $query) }}"><x-icon name="download" /> CSV order</a>
  <button class="btn sm" type="button" data-print><x-icon name="printer" /> Cetak</button>
</div></div>
<form class="toolbar no-print" style="align-items:center"><label for="dari">Dari</label><input class="input" type="date" id="dari" name="dari" value="{{ $query['dari'] }}"><label for="sampai">sampai</label><input class="input" type="date" id="sampai" name="sampai" value="{{ $query['sampai'] }}"><button class="btn line sm">Tampilkan</button></form>
@if ($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
<p class="muted" style="margin-bottom:20px">Kunjungan dan layanan {{ tanggal($from, 'D MMMM YYYY') }} sampai {{ tanggal($to, 'D MMMM YYYY') }}</p>
<div class="stats">
  <div><b>{{ $reservationStatus->sum() }}</b>Reservasi</div><div><b>{{ $reservationStatus['selesai'] ?? 0 }}</b>Kunjungan selesai</div><div><b>{{ $orderStatus->sum() }}</b>Order</div><div><b>{{ rupiah($income) }}</b>Pembayaran lunas</div>
</div>
<div class="two" style="grid-template-columns:repeat(auto-fit,minmax(min(360px,100%),1fr));gap:36px">
  <section><h2 class="h-sm">Kunjungan per poli</h2>
    @php $max = max(1, $perPoli->max() ?? 0); @endphp
    <table class="beds">@forelse ($perPoli as $name => $n)<tr><th scope="row">{{ $name }}</th><td><span class="bar" aria-hidden="true"><i style="width:{{ round($n / $max * 100) }}%"></i></span></td><td>{{ $n }}</td></tr>@empty<tr><td>Belum ada kunjungan di periode ini.</td></tr>@endforelse</table></section>
  <section><h2 class="h-sm">Order per layanan</h2>
    <table class="beds">@forelse ($perService as $name => $s)<tr><th scope="row">{{ $name }}</th><td>{{ $s['count'] }} orang</td><td>{{ rupiah($s['total']) }}</td></tr>@empty<tr><td>Belum ada order di periode ini.</td></tr>@endforelse</table></section>
  <section><h2 class="h-sm">Status reservasi</h2>
    <table class="beds">@foreach (\App\Models\Reservation::STATUSES as $k => $label)<tr><th scope="row">{{ $label }}</th><td>{{ $reservationStatus[$k] ?? 0 }}</td></tr>@endforeach</table></section>
  <section><h2 class="h-sm">Pembayaran lunas per cara bayar</h2>
    <table class="beds">@forelse ($perMethod as $m => $total)<tr><th scope="row">{{ \App\Models\Payment::METHODS[$m] ?? 'Lainnya' }}</th><td>{{ rupiah($total) }}</td></tr>@empty<tr><td>Belum ada pembayaran lunas.</td></tr>@endforelse</table>
    <h2 class="h-sm" style="margin-top:28px">Penjamin</h2>
    <table class="beds">@foreach (\App\Models\Reservation::GUARANTORS as $k => $label)<tr><th scope="row">{{ $label }}</th><td>{{ $guarantors[$k] ?? 0 }}</td></tr>@endforeach</table></section>
</div>
@endsection
