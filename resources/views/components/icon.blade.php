@props(['name'])
@php
    $path = resource_path("icons/{$name}.svg");
    preg_match('/<svg[^>]*>(.*)<\/svg>/s', is_file($path) ? file_get_contents($path) : '', $svg);
@endphp
<svg {{ $attributes->merge(['class' => 'icon']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $svg[1] ?? '' !!}</svg>
