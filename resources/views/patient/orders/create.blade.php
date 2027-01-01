@extends('layouts.app')
@section('title', 'Order '.$service->name)
@section('content')
<div class="wrap page">
  <a class="crumb" href="{{ route('layanan.show', $service) }}"><x-icon name="arrow-left" /> {{ $service->name }}</a>
  <h1 style="margin-bottom:28px">Order {{ $service->name }}</h1>
  <div class="two">
    <form method="post" action="{{ route('order.create', $service) }}" class="stack">
      @csrf
      <div class="form-grid">
        <x-field name="scheduled_date" :label="__('Tanggal layanan')" type="date" min="{{ today()->toDateString() }}" required />
        <x-field name="quantity" :label="__('Jumlah orang')" type="number" :value="1" min="1" max="10" required oninput="document.querySelector('#total').textContent = 'Rp' + ({{ (int) $service->price }} * Math.max(1, this.value || 1)).toLocaleString('id-ID')" />
      </div>
      <x-field name="notes" :label="__('Catatan (opsional)')" type="textarea" maxlength="500" />
      <div><button class="btn">{{ __('Order layanan') }}</button></div>
    </form>
    <aside class="panel stack"><div><span class="muted small">{{ __('Total tagihan') }}</span><br><b id="total" style="font-size:1.8rem;color:var(--navy)">{{ rupiah($service->price * max(1, (int) old('quantity', 1))) }}</b></div><p class="help">{{ __('Bayar di kasir rumah sakit pada hari layanan. Statusnya bisa dilihat di Order saya.') }}</p></aside>
  </div>
</div>
@endsection
