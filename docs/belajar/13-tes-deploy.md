# 13. Tes dan pemasangan

## Tes otomatis

`tests/Feature/RsLeonaTest.php` berisi 22 tes untuk aturan di proposal. Menjalankannya:

```bash
php artisan test
```

Tes memakai database SQLite sementara di memori (diatur di `phpunit.xml`), jadi data MySQL-mu tidak tersentuh.

**Cara membaca satu tes.**

`tests/Feature/RsLeonaTest.php`

```php
public function test_slot_yang_sama_tidak_bisa_dipesan_dua_kali(): void
{
    $data = $this->slot(Doctor::find(8));
    $this->actingAs($this->newPatient(1), 'patient')->post('/janji', $data)->assertSessionHasNoErrors();
    $this->actingAs($this->newPatient(2), 'patient')->post('/janji', $data)->assertSessionHasErrors('time');
}
```

Polanya: siapkan data, lakukan aksi, periksa hasil. `actingAs` berarti berpura-pura masuk sebagai pasien itu.

Menjalankan satu tes saja:

```bash
php artisan test --filter=slot_yang_sama
```

> Tes ini memeriksa pemesanan **berurutan**. Pemesanan yang benar-benar bersamaan diuji terpisah di MariaDB, karena SQLite tidak punya penguncian baris.

## File .env

`.env` berisi hal yang berbeda di tiap komputer dan hal rahasia: password database, kunci API. File ini **tidak masuk GitHub**. Yang masuk hanya `.env.example` tanpa nilai rahasia.

| Pengaturan | Laptop | Server |
| --- | --- | --- |
| `APP_ENV` | `local` | `production` |
| `APP_DEBUG` | `true` | `false`, supaya detail error tidak terlihat orang |
| `APP_URL` | `http://127.0.0.1:8000` | `https://leona.darrentaolin.com` |

## Alur pembaruan

```mermaid
flowchart LR
  A[Ubah kode di laptop] --> B[php artisan test]
  B --> C[git commit dan push]
  C --> D[GitHub]
  D --> E[git pull di server]
  E --> F[php artisan optimize]
```

```bash
# di laptop
git add -A
git commit -m "Jelaskan perubahannya"
git push

# di server
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
```

- `migrate` hanya menjalankan migration **baru**, data tetap ada.
- `migrate:fresh` **menghapus semua tabel** lalu membuat ulang. Jangan dipakai bila datanya penting.
- `optimize` menyimpan konfigurasi dalam cache. Setelah mengubah `.env` di server, jalankan lagi.

## Bekerja berdua

```bash
git pull                      # selalu ambil perubahan teman dulu
git switch -c nama-fitur      # kerjakan di cabang sendiri
git push -u origin nama-fitur # lalu buat Pull Request di GitHub
```

## Bila ada masalah

| Gejala | Yang dicek |
| --- | --- |
| Halaman "Ada gangguan di situs" | 30 baris terakhir log: `tail -n 30 storage/logs/laravel.log` |
| `Connection refused` | MySQL belum menyala |
| `Access denied for user` | Username atau password database di `.env` |
| `No application encryption key` | `php artisan key:generate` |
| Perubahan `.env` tidak terasa | `php artisan optimize:clear` |
| `Class not found` | `composer install` atau `composer dump-autoload` |

## Pertanyaan yang mungkin muncul

**Kenapa perlu tes otomatis?**
Supaya perubahan di satu fitur tidak diam-diam merusak fitur lain. Mengecek 22 aturan dengan tangan butuh waktu lama; tes selesai dalam hitungan detik.

---

[← Sebelumnya](12-keamanan.md) | [Daftar isi](README.md) | [Berikutnya →](14-presentasi.md)
