@extends('layouts.admin')
@section('title', 'Order '.$order->order_code)
@section('content')
<a class="crumb" href="{{ route('admin.order.index') }}"><x-icon name="arrow-left" /> Order & Pembayaran</a>
<div class="row" style="margin-bottom:24px"><h1>{{ $order->order_code }}</h1><x-badge :status="$order->status" :labels="\App\Models\Order::STATUSES" /></div>
<div class="two"><div>
  <dl class="dl side">
    <div><dt>Pasien</dt><dd><a href="{{ route('admin.pasien.show', $order->patient_id) }}">{{ $order->patient->full_name }}</a>, {{ $order->patient->phone }}</dd></div>
    <div><dt>Layanan</dt><dd>{{ $order->service->name }}</dd></div>
    <div><dt>Tanggal</dt><dd>{{ tanggal($order->scheduled_date) }}</dd></div>
    <div><dt>Jumlah</dt><dd>{{ $order->quantity }} orang</dd></div>
    <div><dt>Total</dt><dd>{{ rupiah($order->total_price) }}</dd></div>
    <div><dt>Catatan</dt><dd>{{ $order->notes ?: '–' }}</dd></div>
  </dl>
  @include('admin._status', ['action' => route('admin.order.status', $order->id)])
  @if ($order->notifications->isNotEmpty())<h2 style="font-size:1.15rem;margin:32px 0 8px">Notifikasi</h2><div class="items">@foreach ($order->notifications as $n)<div class="item small" style="padding:10px 0"><div>{{ $n->message }}<br><span class="muted">{{ tanggal($n->sent_at, 'D MMM YYYY, HH.mm') }}, {{ $n->channel }}, {{ $n->status }}</span></div></div>@endforeach</div>@endif
</div>
  @include('admin._payment', ['payment' => $order->payment, 'amount' => $order->total_price + 0, 'action' => route('admin.order.payment', $order->id)])
</div>
@endsection
