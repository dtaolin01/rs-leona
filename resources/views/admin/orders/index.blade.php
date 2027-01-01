@extends('layouts.admin')
@section('title', 'Order & Pembayaran')
@section('content')
<div class="head"><h1>Order & Pembayaran</h1></div>
<form class="toolbar"><input class="input" type="search" name="cari" value="{{ request('cari') }}" placeholder="Kode, pasien, atau layanan" aria-label="Cari"><input class="input" type="date" name="tanggal" value="{{ request('tanggal') }}" aria-label="Tanggal layanan" onchange="this.form.submit()">
<select class="input" name="status" aria-label="Status" onchange="this.form.submit()"><option value="">Semua status</option>@foreach (\App\Models\Order::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select><select class="input" name="bayar" aria-label="Pembayaran" onchange="this.form.submit()"><option value="">Semua pembayaran</option>@foreach (\App\Models\Payment::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('bayar') === $k)>{{ $v }}</option>@endforeach</select><button class="btn line sm">Cari</button></form>
@if ($orders->isEmpty())<p class="empty">Tidak ada order yang cocok.</p>@else
<div class="scroll"><table class="table"><thead><tr><th>Kode</th><th>Pasien</th><th>Layanan</th><th>Tanggal</th><th>Total</th><th>Status</th><th>Pembayaran</th></tr></thead><tbody>
@foreach ($orders as $o)<tr><td><a href="{{ route('admin.order.show', $o->id) }}"><b>{{ $o->order_code }}</b></a></td><td>{{ $o->patient->full_name }}</td><td>{{ $o->service->name }}</td><td style="white-space:nowrap">{{ tanggal($o->scheduled_date, 'D MMM YYYY') }}</td><td>{{ rupiah($o->total_price) }}</td><td><x-badge :status="$o->status" :labels="\App\Models\Order::STATUSES" /></td><td>@if ($o->payment)<x-badge :status="$o->payment->status" :labels="\App\Models\Payment::STATUSES" />@endif</td></tr>@endforeach
</tbody></table></div>{{ $orders->links() }}@endif
@endsection
