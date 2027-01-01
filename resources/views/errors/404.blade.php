@extends('layouts.app')
@section('title', __('Halaman tidak ditemukan'))
@section('content')<div class="wrap page"><div class="empty"><h1>{{ __('Halaman tidak ditemukan') }}</h1><p>{{ __('Alamatnya mungkin berubah atau datanya sudah dihapus.') }}</p><a class="btn" href="{{ route('home') }}">{{ __('Ke beranda') }}</a></div></div>@endsection
