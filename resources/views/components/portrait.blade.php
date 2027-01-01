{{-- Foto dokter; bila belum ada, tampilkan huruf awal namanya --}}
@props(['doctor', 'round' => false])
<span @class(['portrait', 'round' => $round])>
@if ($doctor->photo)
  <img src="{{ asset($doctor->photo) }}" alt="Foto {{ $doctor->name }}" loading="lazy">
@else
  <span class="initials" aria-hidden="true">{{ $doctor->initials() }}</span>
@endif
</span>
