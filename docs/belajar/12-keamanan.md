# 12. Keamanan

## Ringkasan

| Ancaman | Contohnya | Cara dicegah | Letaknya |
| --- | --- | --- | --- |
| SQL injection | Mengetik `' OR 1=1` di pencarian | Eloquent memisahkan perintah dan nilai | Semua model |
| XSS | Menulis `<script>` di testimoni | `{{ }}` mengubahnya menjadi teks biasa | Semua view |
| CSRF | Situs lain mengirim form atas nama pasien | Token `@csrf` | Semua form |
| IDOR | Mengganti ID di alamat | Pencarian dimulai dari pasien yang masuk | `app/Http/Controllers/Patient` |
| Menebak OTP | Mencoba semua angka | Dikunci setelah 5 kali salah | `app/Services/OtpService.php` |
| Menebak password admin | Mencoba banyak password | 10 percobaan per menit | `routes/web.php` |
| Unggahan berbahaya | Mengunggah `.php` sebagai foto | Hanya gambar, nama file diganti | `app/Http/Controllers/Admin/CrudController.php` |
| Mengubah harga | Mengedit form lewat Inspect Element | Harga dihitung di server | `app/Services/OrderService.php` |
| Rumus di CSV | Nama pasien `=1+1` | Diberi tanda kutip | `app/Http/Controllers/Admin/ReportController.php` |
| Membuka `.env` | `situs.com/.env` | Semua diarahkan ke folder `public` | `.htaccess` |

## Kode penting

**Membatasi hak akses.** Semua alamat di dalam grup ini butuh login pasien yang masih aktif:

`routes/web.php`

```php
Route::middleware(['auth:patient', 'patient.active'])->group(function () {
```

**Password admin** disimpan dalam bentuk hash (bcrypt). Cukup satu baris di model:

`app/Models/Admin.php`

```php
protected $casts = [
    'password' => 'hashed',
];
```

Setiap password yang disimpan otomatis di-hash, jadi isi database pun tidak menunjukkan password aslinya.

**Header keamanan.**

`app/Http/Middleware/SiteHeaders.php`

```php
public function handle(Request $request, Closure $next)
{
    // Panel admin selalu berbahasa Indonesia.
    if (! $request->is('admin*') && $request->session()->get('locale') === 'en') {
        app()->setLocale('en');
    }

    $response = $next($request);
    $response->headers->set('X-Content-Type-Options', 'nosniff');
    $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
    $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
    if (config('leona.prototype')) {
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
    }

    return $response;
}
```

**Batas permintaan per jenis.** `throttle:60,1,masuk` berarti 60 permintaan per menit untuk form masuk. Nama di belakang memisahkan hitungannya, supaya banyak chat tidak ikut menghabiskan jatah login. Batasnya cukup longgar karena satu kelas bisa memakai alamat IP yang sama.

## Yang belum aman dan harus diakui

1. **OTP tampil di layar** selama mode demo. Siapa pun yang tahu nomor HP pasien bisa masuk.
2. **NIK disimpan apa adanya** di database. Sistem sungguhan sebaiknya mengenkripsinya.
3. **Belum ada verifikasi dua langkah** untuk admin.
4. **Belum ada peran** yang berbeda untuk tiap admin.

Karena itu situs ini tidak boleh diisi data pasien asli. Menyebutkan keterbatasan ini saat presentasi justru menunjukkan bahwa kamu memahami sistemnya.

## Coba sendiri

1. Tulis testimoni berisi `<b>tebal</b><script>alert(1)</script>`. Yang tampil hanya teksnya.
2. Hapus `@csrf` dari satu form, lalu kirim. Hasilnya halaman 419. Kembalikan lagi setelahnya.
3. Di tinker: `App\Models\Admin::first()->password`. Bandingkan dengan password yang kamu ketik.

---

[← Sebelumnya](11-tampilan.md) | [Daftar isi](README.md) | [Berikutnya →](13-tes-deploy.md)
