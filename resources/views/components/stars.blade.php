@props(['value'])
<span class="stars" role="img" aria-label="{{ $value }} dari 5 bintang">{{ str_repeat('★', $value) }}<span class="none">{{ str_repeat('★', 5 - $value) }}</span></span>
