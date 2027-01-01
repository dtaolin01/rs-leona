@extends('layouts.app')
@section('title', __('Dokter'))
@section('content')
<div class="wrap page">
@include('partials.flash')
<div class="page-head"><h1>{{ __('Dokter & jadwal praktik') }}</h1><p><a href="{{ route('jadwal') }}">{{ __('Lihat jadwal mingguan semua dokter') }}</a></p></div>
<form class="finder" style="margin:0 0 32px" action="{{ route('dokter') }}">
  <x-field name="poli" :label="__('Spesialis / poli')" :options="$specialists->pluck('name', 'id')" :placeholder="__('Semua poli')" :value="$filter['poli'] ?? ''" />
  <x-field name="nama" :label="__('Nama dokter')" :placeholder="__('Ketik nama dokter')" :value="$filter['nama'] ?? ''" />
  <x-field name="tanggal" :label="__('Praktik pada tanggal')" type="date" :value="$filter['tanggal'] ?? ''" />
  <button class="btn"><x-icon name="search" /> {{ __('Cari Dokter') }}</button>
</form>
@if (array_filter($filter))<p style="margin-bottom:20px">{{ $doctors->count() }} dokter ditemukan{{ ($filter['tanggal'] ?? null) ? ' untuk '.tanggal($filter['tanggal']) : '' }}. <a href="{{ route('dokter') }}">{{ __('Hapus filter') }}</a></p>@endif
@if ($doctors->isEmpty())<div class="empty"><p>{{ __('Tidak ada dokter yang cocok. Coba tanggal atau poli lain.') }}</p><a class="btn line" href="{{ route('dokter') }}">{{ __('Tampilkan semua dokter') }}</a></div>@endif
<div class="docs">@foreach ($doctors as $d)<x-doctor-card :doctor="$d" />@endforeach</div>
</div>
@endsection
