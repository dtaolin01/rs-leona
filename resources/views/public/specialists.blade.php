@extends('layouts.app')
@section('title', __('Spesialis'))
@section('content')
<div class="wrap page">
@include('partials.flash')
<div class="page-head"><h1>{{ __('Spesialis') }}</h1><p>Belum yakin harus ke spesialis mana? <button type="button" class="linkbtn" data-open-leona>Ceritakan keluhan Anda ke Leona AI</button>.</p></div>
<div class="polis">
@foreach ($specialists as $s)
  <a href="{{ route('spesialis.show', $s) }}"><x-icon :name="$s->icon ?: 'stethoscope'" /><div><h3>{{ __($s->name) }} <span class="muted" style="font-weight:500">{{ $s->title_code }}</span></h3><p>{{ $s->description }}</p><b class="small">{{ $s->doctors_count }} dokter</b></div></a>
@endforeach
</div>
</div>
@endsection
