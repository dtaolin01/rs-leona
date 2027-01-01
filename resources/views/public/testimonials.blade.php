@extends('layouts.app')
@section('title', __('Testimoni'))
@section('content')
<div class="wrap page">
@include('partials.flash')
<div class="page-head between row"><div class="stack" style="gap:8px"><h1>{{ __('Testimoni pasien') }}</h1>@if ($total)<p>Nilai rata-rata {{ number_format($average, 1, ',') }} dari 5, dari {{ $total }} testimoni.</p>@endif</div>
<a class="btn line" href="{{ route('akun.testimoni.create') }}">{{ __('Tulis testimoni') }}</a></div>
@if (! $total)<p class="empty">Belum ada testimoni. Jadilah yang pertama berbagi pengalaman.</p>@endif
<div class="quotes">@foreach ($testimonials as $t)@include('public._quote')@endforeach</div>
{{ $testimonials->links() }}
</div>
@endsection
