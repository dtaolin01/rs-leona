<figure class="quote" style="margin:0">
  <x-stars :value="$t->rating" />
  <blockquote>{{ Str::limit($t->content, 220) }}</blockquote>
  <figcaption class="small"><b>{{ $t->patient->firstName() }}</b><br><span class="muted">{{ $t->doctor ? 'Pasien '.$t->doctor->name.', ' : '' }}{{ tanggal($t->created_at, 'MMMM YYYY') }}</span>
  @if (mb_strlen($t->content) > 220)<br><a href="{{ route('testimoni.show', $t) }}">{{ __('Baca selengkapnya') }}</a>@endif</figcaption>
</figure>
