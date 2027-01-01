@extends('layouts.account')
@section('title', __('Testimoni'))
@section('account')
<a class="crumb" href="{{ route('akun.testimoni.index') }}"><x-icon name="arrow-left" /> {{ __('Testimoni saya') }}</a>
<h1 style="margin-bottom:24px">{{ $testimonial->exists ? 'Ubah testimoni' : 'Tulis testimoni' }}</h1>
<form method="post" action="{{ $testimonial->exists ? route('akun.testimoni.update', $testimonial->id) : route('akun.testimoni.store') }}" class="stack" style="max-width:620px">
  @csrf @if ($testimonial->exists) @method('put') @endif
  <fieldset><legend class="label">{{ __('Nilai') }}</legend><div class="rate">@for ($i = 5; $i >= 1; $i--)<input type="radio" id="r{{ $i }}" name="rating" value="{{ $i }}" required @checked((int) old('rating', $testimonial->rating) === $i)><label for="r{{ $i }}"><span class="skip">{{ $i }} bintang</span>★</label>@endfor</div>@error('rating')<p class="error">{{ $message }}</p>@enderror</fieldset>
  <x-field name="doctor_id" :label="__('Dokter (opsional)')" :options="$doctors->pluck('name', 'id')" :placeholder="__('Testimoni umum untuk RS Leona')" :value="$testimonial->doctor_id" />
  <x-field name="content" :label="__('Pengalaman Anda')" type="textarea" rows="6" maxlength="1000" :value="$testimonial->content" help="Nama depan Anda tampil di halaman publik. Jangan menulis detail penyakit yang ingin dirahasiakan." required />
  <div><button class="btn">{{ $testimonial->exists ? 'Simpan perubahan' : 'Tayangkan testimoni' }}</button></div>
</form>
@endsection
