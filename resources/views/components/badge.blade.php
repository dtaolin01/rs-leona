@props(['status', 'labels'])
<span class="badge {{ $status }}">{{ __($labels[$status]) }}</span>
