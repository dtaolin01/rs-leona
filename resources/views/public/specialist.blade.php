@extends('layouts.app')
@section('title', 'Spesialis '.$specialist->name)
@section('content')
<div class="wrap page">
@include('partials.flash')
<a class="crumb" href="{{ route('spesialis') }}"><x-icon name="arrow-left" /> {{ __('Semua spesialis') }}</a>
<div class="page-head"><h1>Spesialis {{ $specialist->name }}</h1><p>{{ $specialist->description }}</p></div>
@if ($services->isNotEmpty())<div class="chips" style="margin-bottom:28px">@foreach ($services as $s)<a class="chip" href="{{ route('layanan.show', $s) }}">{{ $s->name }}</a>@endforeach</div>@endif
@if ($doctors->isEmpty())<p class="empty">{{ __('Belum ada dokter yang bertugas di spesialis ini.') }}</p>@endif
<div class="docs">@foreach ($doctors as $d)<x-doctor-card :doctor="$d" />@endforeach</div>
</div>
@endsection
