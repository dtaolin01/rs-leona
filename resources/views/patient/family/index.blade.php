@extends('layouts.account')
@section('title', __('Anggota keluarga'))
@section('account')
<div class="head"><h1>{{ __('Anggota keluarga') }}</h1><a class="btn" href="{{ route('akun.keluarga.create') }}">{{ __('Tambah anggota') }}</a></div>
@if ($members->isEmpty())<p class="empty">{{ __('Belum ada anggota keluarga. Tambahkan supaya Anda bisa membuat janji temu untuk mereka.') }}</p>@endif
<div class="items">
@foreach ($members as $m)
  <article class="item">
    <div><h3>{{ $m->full_name }}</h3><p class="small muted">{{ $m->relationship === 'anak' && app()->getLocale() === 'en' ? 'Child' : __(\App\Models\FamilyMember::RELATIONSHIPS[$m->relationship]) }}, lahir {{ tanggal($m->birth_date, 'D MMMM YYYY') }}</p></div>
    <div class="row"><a class="btn line sm" href="{{ route('akun.keluarga.edit', $m->id) }}">{{ __('Ubah') }}</a><form method="post" action="{{ route('akun.keluarga.destroy', $m->id) }}" data-confirm="Hapus {{ $m->full_name }} dari daftar keluarga?">@csrf @method('delete')<button class="btn danger sm">{{ __('Hapus') }}</button></form></div>
  </article>
@endforeach
</div>
@endsection
