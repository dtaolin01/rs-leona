@extends('layouts.account')
@section('title', __('Profil'))
@section('account')
<h1 style="margin-bottom:24px">{{ __('Profil') }}</h1>
<form method="post" action="{{ route('akun.profil') }}" class="stack" style="max-width:560px">
  @csrf @method('put')
  <x-field name="full_name" :label="__('Nama lengkap')" :value="$patient->full_name" required />
  <x-field name="phone" :label="__('Nomor telepon / WhatsApp')" type="tel" :value="$patient->phone" :help="__('Nomor ini dipakai untuk masuk. Pastikan aktif sebelum mengubahnya.')" required />
  <x-field name="address" :label="__('Alamat')" type="textarea" :value="$patient->address" required />
  <x-field name="nik" label="NIK" :value="$patient->nik" inputmode="numeric" maxlength="16" required />
  <div><button class="btn">{{ __('Simpan perubahan') }}</button></div>
</form>
@endsection
