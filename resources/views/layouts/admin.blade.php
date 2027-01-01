<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
  <title>@yield('title') | Admin RS Leona</title>
  <link rel="icon" href="{{ asset('img/logo.png') }}"><link rel="stylesheet" href="{{ asset('css/app.css') }}"><script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body class="admin">
@include('partials.prototype')
<aside class="admin-side" id="menu">
  <a class="brand" href="{{ route('admin.dashboard') }}"><img src="{{ asset('img/logo.png') }}" alt="">Admin RS Leona</a>
  <nav aria-label="Menu admin">
    @foreach ([
      ['admin.dashboard', 'layout-dashboard', 'Dashboard'], ['admin.reservasi.index', 'calendar-check', 'Reservasi'], ['admin.order.index', 'credit-card', 'Order & Pembayaran'], ['admin.laporan', 'clipboard-check', 'Laporan'], ['admin.pasien.index', 'user', 'Pasien'], ['admin.keluarga.index', 'users', 'Anggota Keluarga'], null,
      ['admin.dokter.index', 'stethoscope', 'Dokter'], ['admin.spesialis.index', 'heart-pulse', 'Spesialis'], ['admin.jadwal.index', 'calendar-days', 'Jadwal Dokter'], ['admin.cuti.index', 'calendar-off', 'Cuti Dokter'], ['admin.layanan.index', 'package', 'Layanan'], ['admin.kamar.index', 'bed', 'Kamar Rawat Inap'], ['admin.rekanan.index', 'shield-check', 'Rekanan Asuransi'], null,
      ['admin.artikel.index', 'newspaper', 'Artikel'], ['admin.testimoni.index', 'star', 'Testimoni'], ['admin.basis-jawaban.index', 'bot', 'Basis Jawaban AI'], ['admin.chat.index', 'message-circle', 'Riwayat Chat AI'], null,
      ['admin.notifikasi.index', 'bell', 'Notifikasi'], ['admin.pengaturan', 'settings', 'Pengaturan RS'], ['admin.akun-admin.index', 'user-cog', 'Akun Admin'], ['admin.log.index', 'history', 'Log Aktivitas'],
    ] as $item)
      @if ($item)<a href="{{ route($item[0]) }}" @class(['on' => request()->routeIs(str_replace('.index', '.*', $item[0]))])><x-icon :name="$item[1]" />{{ $item[2] }}</a>@else<hr>@endif
    @endforeach
  </nav>
</aside>
<main class="admin-main">
  <div class="admin-top">
    <button class="menu-btn" data-toggle="#menu" aria-expanded="false" aria-label="Menu"><x-icon name="menu" /></button>
    <a href="{{ route('home') }}" target="_blank">Buka situs</a>
    <form method="post" action="{{ route('admin.logout') }}" class="row" style="margin-left:auto">@csrf<span class="muted">{{ auth('admin')->user()->name }}</span><button class="btn line sm">Keluar</button></form>
  </div>
  @include('partials.flash')
  @yield('content')
</main>
</body>
</html>
