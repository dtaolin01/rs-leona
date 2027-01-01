@extends('layouts.app')
@section('title', 'Testimoni '.$testimonial->patient->firstName())
@section('content')
<div class="wrap page">
@include('partials.flash')
<a class="crumb" href="{{ route('testimoni') }}"><x-icon name="arrow-left" /> {{ __('Semua testimoni') }}</a>
<div class="stack" style="max-width:720px">
  <h1>Testimoni {{ $testimonial->patient->firstName() }}</h1>
  <x-stars :value="$testimonial->rating" />
  <p style="font-size:1.2rem;white-space:pre-line">{{ $testimonial->content }}</p>
  <p class="muted">{{ tanggal($testimonial->created_at, 'D MMMM YYYY') }}{{ $testimonial->updated_at?->gt($testimonial->created_at) ? ', diubah '.tanggal($testimonial->updated_at, 'D MMMM YYYY') : '' }}</p>
  @if ($testimonial->doctor?->is_active)<p>{{ __('Tentang') }} <a href="{{ route('dokter.show', $testimonial->doctor) }}">{{ $testimonial->doctor->name }}</a></p>@endif
</div>
</div>
@endsection
