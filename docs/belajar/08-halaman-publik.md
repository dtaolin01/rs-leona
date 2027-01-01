# 8. Halaman publik

## Gunanya apa

Halaman yang bisa dibuka tanpa masuk: beranda, layanan, spesialis, dokter, jadwal, kamar, artikel, testimoni, tentang, dan kontak.

## File yang terlibat

- `app/Http/Controllers/HomeController.php`: beranda
- `app/Http/Controllers/PublicController.php`: halaman lainnya
- `resources/views/public`: tampilannya
- `resources/views/layouts/app.blade.php`: header, menu, dan footer

## Dari mana isi beranda?

| Bagian | Sumber data |
| --- | --- |
| Nomor IGD, alamat, jam besuk | `hospital_settings` |
| Layanan & Poliklinik | `services` berkategori poliklinik |
| Cari Dokter | `doctors` yang aktif |
| Fasilitas penunjang | `services` berkategori penunjang |
| Kamar rawat inap | `room_classes` |
| Cerita pasien | `testimonials` bernilai 4 ke atas |
| Artikel & Promo | `articles` yang sudah terbit |

Jadi hampir semua isi bisa diubah dari panel admin tanpa menyentuh kode.

## Kode penting

**Pencarian dokter.**

`app/Http/Controllers/PublicController.php`

```php
public function doctors(Request $request)
{
    $filter = $request->validate([
        'poli' => ['nullable', 'integer'],
        'nama' => ['nullable', 'string', 'max:100'],
        'tanggal' => ['nullable', 'date_format:Y-m-d'],
    ]);

    $doctors = Doctor::active()->with('specialist', 'schedules', 'leaves')
        ->when($filter['poli'] ?? null, fn ($q, $id) => $q->where('specialist_id', $id))
        ->when($filter['nama'] ?? null, fn ($q, $name) => $q->where('name', 'like', "%{$name}%"))
        ->orderBy('id')->get();

    if ($date = $filter['tanggal'] ?? null) {
        $day = DoctorSchedule::DAYS[Carbon::parse($date)->dayOfWeekIso - 1];
        $doctors = $doctors->filter(fn ($d) => ! $d->isOnLeave($date) && $d->schedules->where('is_active', true)->contains('day', $day));
    }

    return view('public.doctors', ['doctors' => $doctors, 'specialists' => Specialist::orderBy('id')->get(), 'filter' => $filter]);
}
```

- `when($nilai, ...)`: filter hanya ditambahkan bila diisi. Ini menggantikan banyak `if`.
- Nama dicari dengan `like "%...%"`, artinya mengandung kata itu di bagian mana pun.
- Filter tanggal dikerjakan setelah data diambil, karena harus memeriksa hari praktik sekaligus cuti. Dengan 31 dokter ini tidak terasa; dengan ribuan dokter sebaiknya dipindah ke SQL.

**Pengaturan rumah sakit.** Di Blade cukup ditulis `{{ setting('igd_phone') }}`.

`app/Models/HospitalSetting.php`

```php
public static function get(string $key, string $default = ''): string
{
    self::$cached ??= self::pluck('value', 'key')->all();

    return (string) (self::$cached[$key] ?? $default);
}
```

`self::$cached ??=` berarti tabel dibaca **sekali saja** per permintaan, walaupun `setting()` dipanggil puluhan kali.

**Artikel yang tampil hanya yang terbit.**

`app/Models/Article.php`

```php
public function scopePublished(Builder $query): void
{
    $query->where('is_published', true)->latest('published_at');
}
```

Fungsi berawalan `scope` bisa dipanggil sebagai `Article::published()`. Aturannya ditulis sekali, jadi draf tidak mungkin bocor di salah satu halaman.

**Foto dokter.** Komponen `resources/views/components/portrait.blade.php` menampilkan foto, atau huruf awal nama bila fotonya belum ada.

## Coba sendiri

1. Cari dokter di `/dokter` memakai tanggal hari Minggu. Hasilnya kosong, lengkap dengan saran.
2. Ubah jam besuk di **Pengaturan RS**, lalu cek beranda, halaman Kontak, dan jawaban Leona.
3. Buat artikel tanpa mencentang Terbitkan, lalu coba buka alamatnya sebagai pengunjung.

## Pertanyaan yang mungkin muncul

**Mana data asli dan mana contoh?**
Asli: alamat, telepon, poli, dokter, foto, jam praktik, dan jumlah tempat tidur per kelas. Contoh: harga, lama slot, kuota, tempat tidur kosong, jam besuk, rekanan, dan testimoni.

**Kenapa ada pita "Prototype"?**
Situs ini memakai nama rumah sakit sungguhan. Pita itu dan header `noindex` mencegah orang mengira ini situs resmi.

---

[← Sebelumnya](07-akun-pasien.md) | [Daftar isi](README.md) | [Berikutnya →](09-panel-admin.md)
