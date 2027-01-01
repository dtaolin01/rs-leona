@extends('layouts.account')
@section('title', __('Order saya'))
@section('account')
<div class="head"><h1>{{ __('Order saya') }}</h1><a class="btn" href="{{ route('layanan') }}#penunjang">{{ __('Pilih layanan') }}</a></div>
@if ($orders->isEmpty())<div class="empty"><p>{{ __('Belum ada order. Pesan pemeriksaan lab atau paket medical check-up dari halaman Layanan.') }}</p><a class="btn" href="{{ route('layanan') }}#mcu">{{ __('Lihat paket MCU') }}</a></div>@endif
<div class="items">
@foreach ($orders as $o)
  <article class="item">
    <div><h3><a href="{{ route('akun.order.show', $o->id) }}">{{ $o->service->name }}</a></h3>
      <p class="small">{{ tanggal($o->scheduled_date) }}, {{ rupiah($o->total_price) }}</p><p class="small muted">{{ $o->order_code }}</p></div>
    <div class="row"><x-badge :status="$o->status" :labels="\App\Models\Order::STATUSES" />@if ($o->payment && $o->status !== 'dibatalkan')<x-badge :status="$o->payment->status" :labels="\App\Models\Payment::STATUSES" />@endif</div>
  </article>
@endforeach
</div>
{{ $orders->links() }}
@endsection
