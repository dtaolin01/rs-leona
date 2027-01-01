@extends('layouts.account')
@section('title', __('Anggota keluarga'))
@section('account')
<a class="crumb" href="{{ route('akun.keluarga.index') }}"><x-icon name="arrow-left" /> {{ __('Anggota keluarga') }}</a>
<h1 style="margin-bottom:24px">{{ $member->exists ? 'Ubah data' : 'Tambah anggota keluarga' }}</h1>
<form method="post" action="{{ $member->exists ? route('akun.keluarga.update', $member->id) : route('akun.keluarga.store') }}" class="form-grid" style="max-width:720px">
  @csrf @if ($member->exists) @method('put') @endif
  <x-field name="full_name" :label="__('Nama lengkap')" :value="$member->full_name" placeholder="Sesuai KTP atau KK" required />
  <x-field name="nik" label="NIK" :value="$member->nik" inputmode="numeric" maxlength="16" :placeholder="__('16 digit NIK')" required />
  <x-field name="relationship" :label="__('Hubungan')" :options="\App\Models\FamilyMember::RELATIONSHIPS" :placeholder="__('Pilih hubungan')" :value="$member->relationship" required />
  <x-field name="birth_date" :label="__('Tanggal lahir')" type="date" :value="$member->birth_date?->toDateString()" max="{{ today()->toDateString() }}" required />
  <x-field name="gender" :label="__('Jenis kelamin')" :options="['L' => 'Laki-laki', 'P' => 'Perempuan']" :placeholder="__('Pilih')" :value="$member->gender" required />
  <div class="full"><button class="btn">{{ __('Simpan') }}</button></div>
</form>
@endsection
