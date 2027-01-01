# 11. Tampilan, JavaScript, dan bahasa

## Gunanya apa

Menjelaskan bagaimana halaman disusun, supaya mudah mengubah tampilan tanpa merusak bagian lain.

## File yang terlibat

- `resources/views/layouts`: kerangka halaman (situs, akun, admin)
- `resources/views/components`: potongan yang dipakai berulang
- `public/css/app.css`, `public/js/app.js`, `public/js/leona.js`
- `lang/id/validation.php`, `lang/en.json`

## Blade dalam lima menit

| Tulisan | Artinya |
| --- | --- |
| `{{ $nama }}` | Tampilkan isi, otomatis aman dari kode HTML berbahaya |
| `{!! $html !!}` | Tampilkan apa adanya. Berbahaya untuk isian pengguna |
| `@if`, `@foreach`, `@forelse` | Percabangan dan perulangan |
| `@extends('layouts.app')` | Pakai kerangka ini |
| `@section('content')` | Isi yang dimasukkan ke kerangka |
| `@include('public._beds')` | Sisipkan potongan |
| `<x-icon name="phone" />` | Panggil komponen |
| `@csrf` | Token pengaman form |

## Komponen

Kartu dokter dipakai di beranda, daftar dokter, spesialis, dan layanan. Isinya ditulis sekali:

`resources/views/components/doctor-card.blade.php`

```blade
@props(['doctor'])
<article {{ $attributes->merge(['class' => 'doc']) }}>
  <a href="{{ route('dokter.show', $doctor) }}" tabindex="-1" aria-hidden="true"><x-portrait :doctor="$doctor" /></a>
  <h3><a href="{{ route('dokter.show', $doctor) }}">{{ $doctor->name }}</a></h3>
  <p class="muted small">{{ __('Poli :name', ['name' => __($doctor->specialist->name)]) }}</p>
  <p class="when"><x-icon name="clock" /> <span>@foreach (explode('; ', $doctor->scheduleSummary()) as $line)<span>{{ $line }}</span>@endforeach</span></p>
  <a class="btn line sm" href="{{ route('janji', ['doctor' => $doctor->id]) }}">{{ __('Buat Janji') }}</a>
</article>
```

Komponen `resources/views/components/field.blade.php` membuat label, isian, teks bantuan, dan pesan error sekaligus, serta mengembalikan isian lama (`old()`) bila validasi gagal.

## Warna dan gaya

Warna diambil dari logo dan disimpan sebagai variabel di awal `public/css/app.css`:

`public/css/app.css`

```css
:root {
  --navy: #203B69; --deep: #14284A; --orange: #DC9848; --amber-soft: #FBEBD6; --sky: #4F86B8;
  --mist: #F1F5FA; --line: #D3DCE9; --text: #22314C; --muted: #55657F; --white: #fff;
  --ok: #1F6B4A; --ok-bg: #DDF0E6; --bad: #A3322B; --bad-bg: #FAE3E0;
  --r: 10px;
```

Mengubah `--navy` di satu tempat mengubah seluruh situs. CSS ditulis langsung tanpa Tailwind atau npm, jadi tidak perlu proses *build*.

**Tampilan HP** diatur oleh `@media (max-width: ...)` di bagian bawah file yang sama.

## JavaScript

Pemilih tanggal dan jam dibuat sebagai *class*, karena dipakai di tiga form: Buat Janji, ubah jadwal, dan form admin.

`public/js/app.js`

```js
async loadTimes(date) {
  const doctor = this.doctor;
  this.date = date;
  this.times.innerHTML = `<p class="muted">${__('Memuat jam…')}</p>`;
  this.onchange();
  try {
    const list = await getJson(`/dokter/${doctor}/slot?date=${date}`);
    if (this.date !== date || this.doctor !== doctor) return;
    this.times.replaceChildren(...list.map((t) => {
      const el = radio('time', t.time, t.available ? t.label : `${t.label} ${__('penuh')}`, { disabled: !t.available, checked: t.time === this.initial.time });
      el.firstChild.dataset.label = t.label;
      return el;
    }));
    this.initial = {};
  } catch { this.times.innerHTML = `<p class="error">${__('Jam gagal dimuat. Pilih tanggalnya lagi.')}</p>`; }
  this.onchange();
}
```

- `await getJson(...)`: meminta data ke server tanpa memuat ulang halaman.
- `if (this.date !== date ...) return;`: bila pasien berganti tanggal sebelum jawaban pertama datang, jawaban lama diabaikan. Masalah ini disebut *race condition*.
- `catch`: bila koneksi putus, pasien mendapat petunjuk, bukan halaman yang diam.

## Dua bahasa

Teks ditulis dalam bahasa Indonesia dan dibungkus `__()`:

```blade
<h2>{{ __('Cari Dokter') }}</h2>
```

Bila bahasa Inggris dipilih, Laravel mencari terjemahannya di `lang/en.json`. Bila tidak ada, teks Indonesianya yang tampil. Pilihan disimpan di sesi dan dipasang oleh `app/Http/Middleware/SiteHeaders.php`.

Isi dari database (artikel, deskripsi layanan) belum diterjemahkan.

## Coba sendiri

1. Ganti `--orange` di `public/css/app.css` dengan warna lain, lalu muat ulang.
2. Tambah satu terjemahan di `lang/en.json`, misalnya untuk nama layanan.
3. Buka DevTools (F12) → Network, pilih tanggal di halaman Buat Janji, dan lihat permintaan ke `/slot`.

## Pertanyaan yang mungkin muncul

**Kenapa tidak memakai React atau Vue?**
Sebagian besar halaman hanya menampilkan data. Blade lebih sederhana, cepat dibuka, dan cocok dengan materi kelas. JavaScript hanya dipakai di bagian yang memang interaktif.

**Bagaimana membuat tampilan rapi di HP?**
Dengan CSS Grid, *media query*, dan menu yang berubah menjadi tombol di layar kecil.

---

[← Sebelumnya](10-laporan.md) | [Daftar isi](README.md) | [Berikutnya →](12-keamanan.md)
