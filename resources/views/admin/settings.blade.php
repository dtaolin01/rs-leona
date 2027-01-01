@extends('layouts.admin')
@section('title', 'Pengaturan RS')
@section('content')
<h1 style="margin-bottom:8px">Pengaturan RS</h1><p class="muted" style="margin-bottom:24px">Dipakai di halaman publik, footer, dan jawaban Leona AI.</p>
<form method="post" enctype="multipart/form-data" class="form-grid" style="max-width:820px" action="{{ route('admin.pengaturan') }}">
  @csrf @method('put')
  @foreach ($labels as $key => $label)<div @class(['full' => in_array($key, ['tagline', 'address', 'visiting_rules', 'maps_query'])])><x-field :name="$key" :label="$label" :value="setting($key)" :type="in_array($key, ['address', 'visiting_rules']) ? 'textarea' : 'text'" rows="2" :help="$key === 'maps_query' ? 'Kosongkan bila belum ada. Peta Google muncul di beranda dan halaman Kontak setelah diisi.' : null" /></div>@endforeach
  <div class="full">
    <x-field name="hero_photo" label="Foto gedung RS" type="file" accept="image/*" help="Tampil di beranda dan halaman Tentang, menggantikan ilustrasi. Pakai foto yang sudah ada izinnya. Maksimal 4 MB." />
    @if (setting('hero_photo'))<img src="{{ asset(setting('hero_photo')) }}" alt="Foto sekarang" style="height:140px;border-radius:10px;margin:12px 0"><label class="check"><input type="checkbox" name="remove_photo" value="1"> Hapus foto dan pakai ilustrasi</label>@endif
  </div>
  <div class="full"><button class="btn">Simpan pengaturan</button></div>
</form>
@endsection
