<div class="partners">@foreach ($partners as $p)<span class="partner">@if ($p->logo)<img src="{{ asset($p->logo) }}" alt="{{ $p->name }}">@else{{ $p->name }}@endif</span>@endforeach</div>
