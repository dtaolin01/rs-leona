@extends('layouts.app')
@section('title', $article->title)
@section('content')
<div class="wrap page">
@include('partials.flash')
<article style="max-width:760px;margin:0 auto">
  <a class="crumb" href="{{ route('artikel') }}"><x-icon name="arrow-left" /> {{ __('Semua artikel') }}</a>
  <h1>{{ $article->title }}</h1>
  <p class="muted" style="margin:14px 0 24px">{{ \App\Models\Article::CATEGORIES[$article->category] }}, {{ tanggal($article->published_at, 'D MMMM YYYY') }}, oleh {{ $article->admin->name }}</p>
  <x-cover :article="$article" big />
  <div class="prose" style="margin-top:32px;font-size:1.08rem">@foreach (preg_split('/\R{2,}/', trim($article->content)) as $p)<p>{!! nl2br(e($p)) !!}</p>@endforeach</div>
  @if ($article->category === 'tips')<div class="flash" style="margin-top:32px"><x-icon name="info" /> Informasi umum, bukan pengganti pemeriksaan dokter.</div>@endif
</article>
@if ($others->isNotEmpty())
  <h2 style="margin:64px 0 24px">{{ __('Artikel lain') }}</h2>
  <div class="articles">@foreach ($others as $a)@include('public._article')@endforeach</div>
@endif
</div>
@endsection
