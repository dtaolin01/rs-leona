@extends('layouts.app')
@section('title', __('Artikel'))
@section('content')
<div class="wrap page">
@include('partials.flash')
<div class="page-head"><h1>{{ __('Artikel & Promo Kesehatan') }}</h1></div>
<div class="chips" style="margin-bottom:28px">
  <a href="{{ route('artikel') }}" @class(['chip', 'on' => ! $category])>{{ __('Semua') }}</a>
  @foreach (\App\Models\Article::CATEGORIES as $key => $label)<a href="{{ route('artikel', ['kategori' => $key]) }}" @class(['chip', 'on' => $category === $key])>{{ __($label) }}</a>@endforeach
</div>
@if ($articles->isEmpty())<p class="empty">{{ __('Belum ada artikel di kategori ini.') }}</p>@endif
<div class="articles">@foreach ($articles as $a)@include('public._article')@endforeach</div>
{{ $articles->links() }}
</div>
@endsection
