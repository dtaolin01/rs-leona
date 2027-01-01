{{-- Sampul artikel: gambar unggahan, atau garis logo dengan ikon kategori --}}
@props(['article', 'big' => false])
@php
    [$bg, $a, $b, $icon] = match ($article->category) {
        'promo' => ['#DC9848', '#203B69', '#fff', 'badge-percent'],
        'berita' => ['#4F86B8', '#fff', '#F0B56C', 'megaphone'],
        default => ['#203B69', '#DC9848', '#fff', 'lightbulb'],
    };
    $flip = $article->id % 2 ? 'scale(1 1)' : 'translate(400 0) scale(-1 1)';
@endphp
<div class="cover {{ $big ? 'big' : '' }}">
@if ($article->cover_image)
  <img src="{{ asset($article->cover_image) }}" alt="" loading="lazy">
@else
  <svg viewBox="0 0 400 220" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
    <path fill="{{ $bg }}" d="M0 0h400v220H0z"/>
    <g transform="{{ $flip }}"><path d="M40-10c-70 90-50 190 30 240h40C20 170 0 80 40-10Z" fill="{{ $b }}"/><path d="M300-10c80 70 90 170 20 240h-32c64-80 60-160 12-240Z" fill="{{ $a }}"/></g>
    <svg x="160" y="70" width="80" height="80" style="color: {{ $bg === '#DC9848' ? '#14284A' : '#fff' }}"><x-icon :name="$icon" width="80" height="80" style="width:80px;height:80px" /></svg>
  </svg>
@endif
</div>
