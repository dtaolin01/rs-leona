# 0. Dasar: cara kerja Laravel di proyek ini

## Gunanya apa

Semua fitur di website ini mengikuti pola yang sama. Begitu pola ini dipahami, 20 halaman lain jauh lebih mudah dibaca.

## Alur satu permintaan

Contoh: pasien membuka halaman `/dokter/1`.

```mermaid
flowchart LR
  A[Browser] --> B[Route]
  B --> C[Middleware]
  C --> D[Controller]
  D --> E[Model / Service]
  E --> F[(MySQL)]
  D --> G[View Blade]
  G --> A
```

1. **Route** mencocokkan alamat `/dokter/{doctor}` dengan fungsi yang menanganinya.
2. **Middleware** memeriksa dulu: bahasa apa, sudah login atau belum.
3. **Controller** mengambil data yang dibutuhkan.
4. **Model** menerjemahkan kode PHP menjadi perintah SQL.
5. **View** mengubah data menjadi HTML, lalu dikirim ke browser.

## Istilah yang dipakai terus

| Istilah | Artinya | Ibaratnya di rumah sakit |
| --- | --- | --- |
| Route | Daftar alamat dan siapa yang menangani | Papan petunjuk arah |
| Middleware | Pemeriksaan sebelum masuk | Satpam |
| Controller | Menerima permintaan, menyiapkan jawaban | Petugas loket |
| Service | Aturan bisnis yang rumit | Dokter spesialis yang dirujuk loket |
| Model | Wakil satu tabel database | Lemari arsip |
| View | Tampilan HTML | Brosur yang diterima pasien |
| Migration | Resep membuat tabel | Denah lemari arsip |
| Seeder | Pengisi data awal | Arsip pertama |

## Peta folder

| Folder | Isinya |
| --- | --- |
| `routes/web.php` | Semua alamat website |
| `app/Http/Controllers/PublicController.php` | Halaman yang bisa dibuka siapa saja |
| `app/Http/Controllers/Patient` | Fitur untuk pasien yang sudah masuk |
| `app/Http/Controllers/Admin` | Panel admin |
| `app/Services` | Aturan bisnis: booking, OTP, order, notifikasi, Leona AI |
| `app/Models` | 20 model, satu untuk tiap tabel |
| `database/migrations` | Struktur tabel |
| `database/seeders/DatabaseSeeder.php` | Data awal |
| `resources/views` | Tampilan Blade |
| `public/css/app.css` | Semua gaya tampilan |
| `public/js/app.js` | Interaksi di browser |
| `config/leona.php` | Pengaturan khusus proyek ini |
| `tests/Feature/RsLeonaTest.php` | Tes otomatis |

## Kode penting

**Route.** Baris ini berarti: bila ada yang membuka `/dokter/angka`, jalankan fungsi `doctor` di `PublicController`.

`routes/web.php`

```php
Route::get('/dokter/{doctor}', 'doctor')->name('dokter.show')->whereNumber('doctor');
```

- `{doctor}` adalah bagian yang berubah-ubah. Laravel otomatis mencari dokter dengan ID itu (*route model binding*). Tidak ketemu berarti 404.
- `whereNumber` menolak alamat seperti `/dokter/abc`.
- `name('dokter.show')` memberi nama, supaya tautan cukup ditulis `route('dokter.show', $dokter)`.

**Controller.**

`app/Http/Controllers/PublicController.php`

```php
public function doctor(Doctor $doctor)
{
    abort_unless($doctor->is_active, 404);
    $doctor->load('specialist', 'schedules', 'leaves');

    return view('public.doctor', [
        'doctor' => $doctor,
        'schedules' => $doctor->schedules->where('is_active', true)->sortBy(fn ($s) => array_search($s->day, DoctorSchedule::DAYS).$s->start_time),
        'leaves' => $doctor->leaves->filter(fn ($l) => $l->end_date->gte(today()))->sortBy('start_date'),
        'testimonials' => $doctor->testimonials()->with('patient')->latest('created_at')->take(6)->get(),
        'rating' => $doctor->testimonials()->avg('rating'),
    ]);
}
```

- `abort_unless(...)`: dokter yang dinonaktifkan dianggap tidak ada.
- `load(...)` mengambil data relasi sekaligus (lihat *eager loading* di [Database](01-database.md)).
- `view('public.doctor', [...])` mengirim data ke `resources/views/public/doctor.blade.php`.

## Kenapa ada folder Services?

Controller sebaiknya hanya menerima permintaan dan memberi jawaban. Aturan rumit, misalnya "slot ini masih kosong atau tidak", dipakai di **tiga tempat**: form pasien, form admin, dan Leona AI. Karena ditulis sekali di `app/Services/BookingService.php`, ketiganya pasti memakai aturan yang sama.

## Coba sendiri

1. Lihat semua alamat website: `php artisan route:list --except-vendor`
2. Tambahkan ini di baris paling bawah `routes/web.php`, lalu buka `/halo/Budi`:
   ```php
   Route::get('/halo/{nama}', fn (string $nama) => "Halo, {$nama}");
   ```
3. Ambil data lewat Terminal dengan `php artisan tinker`, lalu ketik:
   ```php
   App\Models\Doctor::count();
   App\Models\Doctor::first()->specialist->name;
   ```

## Pertanyaan yang mungkin muncul

**Apa itu MVC?**
Model, View, Controller: pemisahan antara data, tampilan, dan pengatur alur. Tujuannya supaya mengubah tampilan tidak merusak data, dan sebaliknya.

**Kenapa memakai Laravel?**
Routing, validasi, ORM, perlindungan CSRF, dan sesi login sudah tersedia dan teruji, jadi waktu dipakai untuk fitur rumah sakitnya.

---

[Daftar isi](README.md) | [Berikutnya →](01-database.md)
