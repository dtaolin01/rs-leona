@extends('layouts.account')
@section('title', 'Order '.$order->order_code)
@section('account')
<a class="crumb" href="{{ route('akun.order.index') }}"><x-icon name="arrow-left" /> {{ __('Order saya') }}</a>
<div class="head" style="align-items:center"><h1>{{ $order->service->name }}</h1><x-badge :status="$order->status" :labels="\App\Models\Order::STATUSES" /></div>
<dl class="dl side">
  <div><dt>{{ __('Kode order') }}</dt><dd>{{ $order->order_code }}</dd></div>
  <div><dt>{{ __('Tanggal layanan') }}</dt><dd>{{ tanggal($order->scheduled_date) }}</dd></div>
  <div><dt>{{ __('Jumlah') }}</dt><dd>{{ $order->quantity }} orang</dd></div>
  <div><dt>{{ __('Total tagihan') }}</dt><dd>{{ rupiah($order->total_price) }}</dd></div>
  <div><dt>{{ __('Pembayaran') }}</dt><dd>@if ($order->payment)<x-badge :status="$order->payment->status" :labels="\App\Models\Payment::STATUSES" />{{ $order->payment->paid_at ? ' '.tanggal($order->payment->paid_at, 'D MMM YYYY, HH.mm') : '' }}@else – @endif</dd></div>
  <div><dt>{{ __('Catatan') }}</dt><dd>{{ $order->notes ?: '–' }}</dd></div>
</dl>
@if ($order->payment?->status === 'belum_bayar')<div class="flash" style="margin-top:20px"><x-icon name="info" /> Tunjukkan kode order ini di kasir untuk membayar.</div>@endif
<button type="button" class="btn line" style="margin-top:20px" data-print><x-icon name="printer" /> <span>{{ $order->payment?->status === 'lunas' ? __('Cetak bukti pembayaran') : __('Cetak') }}</span></button>
@if ($order->canBeCancelled())<form method="post" action="{{ route('akun.order.cancel', $order->id) }}" data-confirm="Batalkan order ini?" style="margin-top:20px">@csrf<button class="btn danger">{{ __('Batalkan order') }}</button></form>@endif
@endsection
