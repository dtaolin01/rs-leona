@props(['doctor'])
<article {{ $attributes->merge(['class' => 'doc']) }}>
  <a href="{{ route('dokter.show', $doctor) }}" tabindex="-1" aria-hidden="true"><x-portrait :doctor="$doctor" /></a>
  <h3><a href="{{ route('dokter.show', $doctor) }}">{{ $doctor->name }}</a></h3>
  <p class="muted small">{{ __('Poli :name', ['name' => __($doctor->specialist->name)]) }}</p>
  <p class="when"><x-icon name="clock" /> <span>@foreach (explode('; ', $doctor->scheduleSummary()) as $line)<span>{{ $line }}</span>@endforeach</span></p>
  <a class="btn line sm" href="{{ route('janji', ['doctor' => $doctor->id]) }}">{{ __('Buat Janji') }}</a>
</article>
