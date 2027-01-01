@extends('layouts.app')
@section('title', __('Kamar rawat inap'))
@section('content')
<div class="wrap page">
@include('partials.flash')
<div class="page-head"><h1>{{ __('Kamar rawat inap') }}</h1><p>Jumlah tempat tidur kosong diperbarui oleh petugas. Hubungi {{ setting('call_center') }} untuk memastikan sebelum datang.</p></div>
<div class="photo-pair"><img class="photo" src="{{ asset('img/foto/bangsal.jpg') }}" alt="Ilustrasi ruang rawat inap bersama"><img class="photo" src="{{ asset('img/foto/kamar.jpg') }}" alt="Ilustrasi kamar perawatan sendiri"></div>
<div class="scroll"><table class="table">
  <thead><tr><th>{{ __('Kelas') }}</th><th>{{ __('Fasilitas') }}</th><th>{{ __('Tarif per malam') }}</th><th>{{ __('Tersedia') }}</th></tr></thead>
  <tbody>@foreach ($rooms as $r)<tr>
    <td><h3>{{ $r->name }}</h3></td><td style="min-width:220px">{{ $r->facilities }}</td><td style="white-space:nowrap"><b>{{ rupiah($r->price_per_night) }}</b></td>
    <td><span class="badge {{ $r->available_beds ? 'ok' : 'off' }}">{{ $r->available_beds ? __(':n dari :total kosong', ['n' => $r->available_beds, 'total' => $r->total_beds]) : __('Penuh') }}</span><br><span class="small muted">{{ tanggal($r->updated_at, 'D MMM, HH.mm') }}</span></td>
  </tr>@endforeach</tbody>
</table></div>
<p class="help" style="margin-top:14px">Jumlah tempat tidur per kelas mengikuti profil RS di Kementerian Kesehatan. Tarif, fasilitas, dan jumlah kosong adalah data contoh.</p>
</div>
@endsection
