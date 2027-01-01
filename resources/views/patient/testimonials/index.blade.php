@extends('layouts.account')
@section('title', __('Testimoni saya'))
@section('account')
<div class="head"><h1>{{ __('Testimoni saya') }}</h1><a class="btn" href="{{ route('akun.testimoni.create') }}">{{ __('Tulis testimoni') }}</a></div>
@if ($testimonials->isEmpty())<p class="empty">{{ __('Belum ada testimoni. Ceritakan pengalaman berobat Anda untuk membantu pasien lain.') }}</p>@endif
<div class="items">
@foreach ($testimonials as $t)
  <article class="item">
    <div><x-stars :value="$t->rating" /><p>{{ $t->content }}</p><p class="small muted">{{ $t->doctor?->name ?? 'Umum' }}, {{ tanggal($t->created_at, 'D MMMM YYYY') }}</p></div>
    <div class="row"><a class="btn line sm" href="{{ route('akun.testimoni.edit', $t->id) }}">{{ __('Ubah') }}</a><form method="post" action="{{ route('akun.testimoni.destroy', $t->id) }}" data-confirm="Hapus testimoni ini?">@csrf @method('delete')<button class="btn danger sm">{{ __('Hapus') }}</button></form></div>
  </article>
@endforeach
</div>
@endsection
