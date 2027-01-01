{{-- Foto dokter; bila belum ada foto, digambar potret sederhana supaya kartu tidak kosong --}}
@props(['doctor', 'round' => false])
@php
    $n = $doctor->id;
    $skin = ['#EAC09A', '#D9A67C', '#C68B5F', '#F0CDAA'][$n % 4];
    $hair = ['#2B2220', '#3A2A22', '#1E1C22'][$n % 3];
    $shirt = ['#DC9848', '#4F86B8', '#203B69'][$n % 3];
    $veil = ['#4F86B8', '#DC9848', '#6B7FA3'][$n % 3];
    $female = $doctor->gender === 'P';
    $hijab = $female && $n % 2 === 1;
@endphp
<span class="portrait {{ $n % 2 ? '' : 'warm' }} {{ $round ? 'round' : '' }}">
@if ($doctor->photo)
  <img src="{{ asset($doctor->photo) }}" alt="Foto {{ $doctor->name }}" loading="lazy">
@else
  <svg viewBox="{{ $round ? '70 20 110 110' : '0 0 250 200' }}" preserveAspectRatio="xMidYMax slice" aria-hidden="true">
    @if ($female && ! $hijab)
      <path d="M84 86c0-34 18-52 41-52s41 18 41 52c0 24 6 44 10 56H74c4-12 10-32 10-56Z" fill="{{ $hair }}"/>
    @endif
    <path d="M52 200c2-38 24-54 52-58h42c28 4 50 20 52 58Z" fill="#fff"/>
    <path d="M104 142h42l-21 34Z" fill="{{ $shirt }}"/>
    <path d="M111 118h28v26c0 6-6 12-14 12s-14-6-14-12Z" fill="{{ $skin }}"/>
    <path d="M104 142l21 34-9 24M146 142l-21 34 9 24" fill="none" stroke="#C4D0E0" stroke-width="2.5" stroke-linejoin="round"/>
    @if (! $female)<path d="M94 94V78a31 32 0 0 1 62 0v16Z" fill="{{ $hair }}"/>@endif
    <ellipse cx="125" cy="92" rx="29" ry="34" fill="{{ $skin }}"/>
    @if ($hijab)
      <path fill-rule="evenodd" d="M125 38c-31 0-43 24-43 54 0 24-6 44-14 58 18 14 36 20 57 20s39-6 57-20c-8-14-14-34-14-58 0-30-12-54-43-54Zm0 24c17 0 26 14 26 32s-11 31-26 31-26-13-26-31 9-32 26-32Z" fill="{{ $veil }}"/>
    @elseif ($female)
      <path d="M95 88c0-22 10-34 30-34s30 12 30 34c-8-4-14-10-18-18-8 10-24 16-42 18Z" fill="{{ $hair }}"/>
    @elseif ($n % 4 === 0)
      <path d="M94 88c-6-34 12-50 32-50 24 0 36 18 30 50-2-10-6-16-10-20-16 4-32 2-42-2-6 6-8 12-10 22Z" fill="{{ $hair }}"/>
    @else
      <path d="M94 86c-4-30 10-46 34-46 22 0 32 16 28 46-3-8-6-14-8-22-14 2-28-2-36-8-8 8-14 16-18 30Z" fill="{{ $hair }}"/>
    @endif
    <g fill="#2B2220"><circle cx="114" cy="92" r="2.6"/><circle cx="136" cy="92" r="2.6"/></g>
    @if ($n % 3 === 1)
      <g fill="none" stroke="#22314C" stroke-width="2"><circle cx="114" cy="92" r="8"/><circle cx="136" cy="92" r="8"/><path d="M122 92h6"/></g>
    @endif
    <path d="M116 108c5 5 13 5 18 0" fill="none" stroke="#8E4B36" stroke-width="2.4" stroke-linecap="round"/>
    <path d="M92 150c-4 18 0 30 8 32M158 150c4 18 0 24-6 30" fill="none" stroke="#203B69" stroke-width="4" stroke-linecap="round"/>
    <circle cx="152" cy="184" r="6" fill="#203B69"/>
  </svg>
@endif
</span>
