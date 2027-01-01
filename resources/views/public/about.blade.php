@extends('layouts.app')
@section('title', 'Tentang RS Leona')
@section('content')
<div class="wrap page">
  <div class="two">
    <div class="stack" style="gap:24px">
      <h1>{{ __('Dari rumah sakit ibu dan anak menjadi rumah sakit umum') }}</h1>
      <p class="prose">{{ __('RS Leona berdiri di Kota Kupang untuk melayani ibu dan anak, lalu berkembang menjadi rumah sakit umum kelas C dengan layanan spesialis, gawat darurat 24 jam, dan rawat inap.') }}</p>
      <ol class="timeline">
        <li><b>2014</b><span>{{ __('Dibuka sebagai Rumah Sakit Ibu dan Anak Leona, diprakarsai dr. Kristanto Chandra Putra, Sp.OG dan dr. Reny Taolin.') }}</span></li>
        <li><b>2015</b><span>{{ __('Menjadi rumah sakit umum agar bisa melayani lebih banyak kebutuhan kesehatan.') }}</span></li>
        <li><b>2025</b><span>{{ __('RS Leona Noelbaki di Kabupaten Kupang mulai beroperasi, setelah RS Leona di Kota Kupang dan Kefamenanu.') }}</span></li>
      </ol>
    </div>
    <aside>
      @if ($photo = setting('hero_photo'))<img class="photo" src="{{ asset($photo) }}" alt="{{ setting('hospital_name') }}" style="margin-bottom:24px">@else<div class="auth-art"><x-art /></div>@endif
      <dl class="dl side">
        <div><dt>{{ __('Kelas') }}</dt><dd>{{ __('Rumah sakit umum kelas C') }}</dd></div>
        <div><dt>{{ __('Direktur') }}</dt><dd>dr. Monica Salim, MARS</dd></div>
        <div><dt>{{ __('Tempat tidur') }}</dt><dd>{{ __('174, termasuk ICU, NICU, dan isolasi') }}</dd></div>
        <div><dt>{{ __('Alamat') }}</dt><dd>{{ setting('address') }}</dd></div>
      </dl>
    </aside>
  </div>
  <p class="help" style="margin-top:36px">Sumber: <a href="https://sirs.kemkes.go.id/fo/home/profile_rs/5371058" target="_blank" rel="noopener">profil RS di Kementerian Kesehatan</a>, dokumen sejarah RSU Leona, dan berita Kabar Malaka. Dilihat 31 Desember 2026.</p>
</div>
@endsection
