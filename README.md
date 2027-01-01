# Website Rumah Sakit Leona

Proyek ALP Web Development, Universitas Ciputra. Laravel 12, Blade, MySQL. CSS dan JavaScript ditulis langsung (tanpa npm).

> **Ingin memahami kodenya?** Baca [Panduan belajar per fitur](docs/belajar/README.md): 15 bab dengan alur, penjelasan kode, latihan, dan pertanyaan presentasi.

## Menjalankan di laptop

Butuh PHP 8.2 ke atas, Composer, dan MySQL (XAMPP sudah cukup).

1. Nyalakan **MySQL** di XAMPP, lalu buat database kosong bernama `rs_leona` di phpMyAdmin.
2. Buka Terminal di folder ini:

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

3. Buka http://127.0.0.1:8000

Bila MySQL Anda memakai password, isi `DB_USERNAME` dan `DB_PASSWORD` di `.env` sebelum `migrate`.

## Memasang di subdomain (Hostinger)

1. **hPanel:** buat subdomain, pilih PHP 8.3, lalu buat database MySQL. Catat nama database, username, dan password-nya.
2. **Kosongkan** folder `public_html` subdomain itu (termasuk `default.php`).
3. Karena repo ini privat, beri server akses baca. Lewat SSH:

```bash
ssh-keygen -t ed25519 -f ~/.ssh/rsleona -N ""
cat ~/.ssh/rsleona.pub
```

Salin hasilnya ke GitHub: repo ini > Settings > Deploy keys > Add deploy key (jangan centang write access).

4. Pasang situs (ganti `SUBDOMAIN`; titik di akhir `git clone` penting):

```bash
cd ~/domains/SUBDOMAIN/public_html
GIT_SSH_COMMAND="ssh -i ~/.ssh/rsleona" git clone git@github.com:dtaolin01/rs-leona.git .
git config core.sshCommand "ssh -i ~/.ssh/rsleona"
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

5. Ubah `.env` di File Manager:

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://SUBDOMAIN
DB_HOST=localhost
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD="..."
ADMIN_PASSWORD="password-admin-pilihanmu"
```

6. Buat tabel dan data contoh:

```bash
php artisan migrate --seed --force
php artisan optimize
```

Login admin tampil di layar setelah perintah pertama. Perintah itu hanya dijalankan sekali.

7. Aktifkan SSL di hPanel, lalu cek bahwa `https://SUBDOMAIN/.env` menampilkan "Halaman tidak ditemukan".

Pembaruan berikutnya: `git pull && composer install --no-dev && php artisan migrate --force && php artisan optimize`. Setiap kali `.env` diubah, jalankan `php artisan optimize` lagi.

## Akun demo

| Peran | Alamat | Masuk dengan |
| --- | --- | --- |
| Pasien | `/masuk` | nomor `080000000001`, kode OTP tampil di layar |
| Admin (lokal) | `/admin/masuk` | `admin@rsleona.test` / `leona123` |
| Admin (server) | `/admin/masuk` | sesuai `ADMIN_EMAIL` dan `ADMIN_PASSWORD` di `.env` |

Jangan simpan data pasien asli selama masih prototype. Sebelum dipakai sungguhan, sambungkan WhatsApp, lalu ubah `OTP_DEMO=false` dan `APP_PROTOTYPE=false`. Selama `OTP_DEMO=true`, siapa pun yang tahu nomor HP pasien bisa masuk ke akunnya.

## Data asli dan data contoh

Alamat, telepon, jenis layanan, jumlah tempat tidur, dan sejarah RS berasal dari sumber publik (tercantum di halaman Tentang). Poli, dokter, foto, dan jam praktik berasal dari data RS (`database/data/jadwal-dokter.csv`). Lama slot (15 menit), kuota, harga, jam besuk, rekanan, dan testimoni adalah contoh. Foto ilustrasi dari Unsplash, sumbernya di `public/img/foto/SUMBER.md`. Foto gedung RS bisa diunggah di Admin > Pengaturan RS.

Sudah memasang versi sebelumnya? Salin `.env` lama, ubah `APP_TIMEZONE=Asia/Makassar` dan `APP_TIMEZONE_LABEL=WITA`, lalu jalankan `php artisan migrate:fresh --seed` (menghapus semua data lama).

## Letak kode

| Bagian proposal | Lokasi |
| --- | --- |
| 20 tabel dan relasinya (7.1, 7.2) | `database/migrations`, `app/Models` |
| Registrasi dan OTP (6.1) | `app/Services/OtpService.php`, `Patient/AuthController.php` |
| Reservasi: slot, kuota, cuti, antrean (6.2) | `app/Services/BookingService.php` |
| Order dan pembayaran (6.3) | `app/Services/OrderService.php`, `Admin/PaymentController.php` |
| Leona AI (6.4) | `app/Services/LeonaAiService.php`, `config/leona.php` |
| Menu admin | `app/Http/Controllers/Admin`; `CrudController.php` adalah dasar semua menu data |
| Data contoh | `database/seeders/DatabaseSeeder.php` |

## Fitur opsional

- **WhatsApp:** isi `FONNTE_TOKEN` di `.env`. Tanpa token, notifikasi hanya tampil di akun pasien.
- **Leona AI dengan model Claude:** isi `ANTHROPIC_API_KEY`. Tanpa kunci, Leona menjawab dari menu Basis Jawaban AI. Kata darurat selalu langsung diarahkan ke IGD.
- **Pengingat H-1:** `php artisan leona:pengingat`. Di server, jalankan `php artisan schedule:run` tiap menit lewat cron.

## Uji otomatis

```bash
php artisan test
```

Ikon: Lucide (ISC). Font: Plus Jakarta Sans (OFL).
