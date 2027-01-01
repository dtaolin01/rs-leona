<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Masuk admin | RS Leona</title><link rel="icon" href="{{ asset('img/logo.png') }}"><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body class="admin-login">
<form class="panel stack" method="post" action="{{ route('admin.login') }}">
  @csrf
  <span class="brand"><img src="{{ asset('img/logo.png') }}" alt="">Admin RS Leona</span>
  <x-field name="email" label="Email" type="email" autocomplete="username" required autofocus />
  <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
  <button class="btn wide">Masuk</button>
  <a class="small" href="{{ route('home') }}">Kembali ke situs</a>
</form>
</body></html>
