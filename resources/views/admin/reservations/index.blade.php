@extends('layouts.admin')
@section('title', 'Reservasi')
@section('content')
<div class="head"><h1>Reservasi</h1><a class="btn sm" href="{{ route('admin.reservasi.create') }}"><x-icon name="plus" /> Buat untuk pasien</a></div>
<form class="toolbar"><input class="input" type="search" name="cari" value="{{ request('cari') }}" placeholder="Nama atau nomor antrean" aria-label="Cari"><input class="input" type="date" name="tanggal" value="{{ request('tanggal') }}" aria-label="Tanggal" onchange="this.form.submit()">
<select class="input" name="status" aria-label="Status" onchange="this.form.submit()"><option value="">Semua status</option>@foreach (\App\Models\Reservation::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select><button class="btn line sm">Cari</button></form>
@if ($reservations->isEmpty())<p class="empty">Tidak ada reservasi yang cocok.</p>@else @include('admin.reservations._table') {{ $reservations->links() }} @endif
@endsection
