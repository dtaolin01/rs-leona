<a class="article-card" href="{{ route('artikel.show', $a->slug) }}">
  <x-cover :article="$a" />
  <span class="small muted">{{ __(\App\Models\Article::CATEGORIES[$a->category]) }}, {{ tanggal($a->published_at, 'D MMM YYYY') }}</span>
  <h3>{{ $a->title }}</h3>
  <p class="small muted">{{ Str::limit(strtok($a->content, "\n"), 110) }}</p>
</a>
