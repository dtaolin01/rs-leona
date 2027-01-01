# 2. Daftar dan masuk dengan OTP

## Gunanya apa

Pasien mendaftar dengan **nama, nomor HP, alamat, dan NIK**, lalu masuk memakai kode 6 digit. Tidak ada password yang perlu diingat.

## File yang terlibat

| File | Tugasnya |
| --- | --- |
| `app/Http/Controllers/Patient/AuthController.php` | Form daftar, masuk, dan verifikasi |
| `app/Services/OtpService.php` | Membuat dan memeriksa kode |
| `app/Http/Middleware/EnsurePatientActive.php` | Mengeluarkan pasien yang dinonaktifkan |
| `config/auth.php` | Dua pintu masuk: pasien dan admin |
| `resources/views/patient/auth.blade.php`, `resources/views/patient/otp.blade.php` | Tampilannya |

## Alurnya

```mermaid
sequenceDiagram
  actor P as Pasien
  participant A as AuthController
  participant O as OtpService
  participant DB as Database
  P->>A: Isi form daftar / nomor HP
  A->>A: Validasi dan samakan format nomor
  A->>O: Kirim kode
  O->>DB: Simpan kode dan batas waktu 5 menit
  A-->>P: Halaman isi kode
  P->>A: Ketik 6 digit
  A->>O: Periksa kode
  O->>DB: Kode benar, hapus supaya tidak dipakai lagi
  A-->>P: Masuk, lanjut ke halaman tujuan
```

## Kode penting

**Menyamakan format nomor HP.** `+62 812...`, `62812...`, dan `0812...` harus dianggap sama, kalau tidak satu orang bisa punya tiga akun.

`app/Models/Patient.php`

```php
public static function normalizePhone(?string $phone): string
{
    $digits = preg_replace('/\D/', '', (string) $phone);

    return str_starts_with($digits, '62') ? '0'.substr($digits, 2) : $digits;
}
```

**Aturan data diri.** Ditulis sekali, dipakai tiga kali: daftar, ubah profil, dan form admin.

`app/Http/Controllers/Patient/AuthController.php`

```php
public static function rules(?int $ignoreId = null): array
{
    return [
        'full_name' => ['required', 'string', 'min:3', 'max:150'],
        'phone' => ['required', 'digits_between:9,15', 'starts_with:0', "unique:".Patient::class.",phone,{$ignoreId}"],
        'address' => ['required', 'string', 'min:5', 'max:500'],
        'nik' => ['required', 'digits:16', "unique:".Patient::class.",nik,{$ignoreId}", 'unique:'.FamilyMember::class.',nik'],
    ];
}
```

- `digits:16`: harus tepat 16 angka.
- `"unique:".Patient::class.",nik,{$ignoreId}"`: belum dipakai pasien lain. `$ignoreId` membuat pasien bisa menyimpan profilnya sendiri tanpa dianggap dobel.
- `'unique:'.FamilyMember::class.',nik'`: NIK juga tidak boleh sama dengan anggota keluarga siapa pun.

**Membuat kode.**

`app/Services/OtpService.php`

```php
public function send(Patient $patient): int
{
    $key = "otp-send:{$patient->id}";
    if (RateLimiter::tooManyAttempts($key, 1)) {
        return RateLimiter::availableIn($key);
    }
    RateLimiter::hit($key, 60);
    RateLimiter::clear("otp-try:{$patient->id}");

    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $minutes = config('leona.otp_minutes');
    $patient->update(['otp_code' => $code, 'otp_expires_at' => now()->addMinutes($minutes)]);

    $this->notifications->send(
        $patient, 'otp',
        "Kode OTP RS Leona: {$code}. Berlaku {$minutes} menit. Jangan berikan kode ini kepada siapa pun.",
        logged: 'Kode OTP untuk masuk sudah dibuat.'
    );

    return 0;
}
```

- `random_int` memakai acak yang aman untuk keamanan. `rand()` bisa ditebak.
- `str_pad` menjaga kode tetap 6 digit, misalnya `004217`.
- `RateLimiter` membatasi satu kiriman per 60 detik.
- Pesan yang dicatat di tabel `notifications` **tidak** berisi kodenya.

**Memeriksa kode.**

`app/Services/OtpService.php`

```php
public function verify(Patient $patient, string $code): ?string
{
    $key = "otp-try:{$patient->id}";
    if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
        return 'Terlalu banyak percobaan. Kirim ulang kode untuk mencoba lagi.';
    }
    if (! $patient->otp_code || $patient->otp_expires_at?->isPast()) {
        return 'Kode sudah tidak berlaku. Kirim ulang kode baru.';
    }
    if (! hash_equals($patient->otp_code, $code)) {
        RateLimiter::hit($key, 600);

        return 'Kode salah. Periksa lagi 6 digit yang Anda terima.';
    }

    RateLimiter::clear($key);
    RateLimiter::clear("otp-send:{$patient->id}");
    $patient->update(['otp_code' => null, 'otp_expires_at' => null]);

    return null;
}
```

Urutannya: sudah terlalu sering salah? → sudah kedaluwarsa? → cocok? Setelah benar, kode dihapus.

## Dua guard: pasien dan admin

`config/auth.php`

```php
'guards' => [
    'patient' => ['driver' => 'session', 'provider' => 'patients'],
    'admin' => ['driver' => 'session', 'provider' => 'admins'],
],
```

Keduanya terpisah. Masuk sebagai pasien tidak memberi akses admin, dan sebaliknya. Di kode terlihat sebagai `auth('patient')` dan `auth('admin')`.

## Mode demo

Karena WhatsApp belum tersambung, `OTP_DEMO=true` di `.env` menampilkan kode di layar. Artinya siapa pun yang tahu nomor HP bisa masuk, jadi **hanya boleh untuk prototype**. Dengan `FONNTE_TOKEN` terisi, kode dikirim lewat WhatsApp oleh `app/Services/WhatsAppService.php`; saat itu `OTP_DEMO` harus diubah ke `false`.

## Coba sendiri

1. Masuk dengan `080000000001`, lalu ketik kode yang salah 5 kali. Yang benar pun akan ditolak sampai kode dikirim ulang.
2. Daftar memakai nomor yang sama dengan format berbeda (`+6280000000001`). Harus ditolak.
3. Saat masih masuk sebagai pasien, buka panel admin di browser lain, nonaktifkan pasien itu, lalu muat ulang halaman akun pasien.

## Pertanyaan yang mungkin muncul

**Kenapa tidak memakai password?**
Pasien rumah sakit beragam usia dan jarang masuk, jadi password mudah lupa. Nomor HP sudah pasti dimiliki.

**Apakah aman menyimpan kode OTP tanpa di-hash?**
Kode berlaku 5 menit, sekali pakai, dan dibatasi 5 percobaan. Untuk sistem sungguhan, kode sebaiknya tetap di-hash. Ini bisa disebut sebagai rencana pengembangan.

**Apa yang terjadi bila belum masuk lalu menekan Buat Janji?**
Laravel menyimpan alamat tujuan, mengarahkan ke `/masuk`, lalu `redirect()->intended()` mengembalikan pasien ke halaman tadi setelah berhasil masuk.

---

[← Sebelumnya](01-database.md) | [Daftar isi](README.md) | [Berikutnya →](03-jadwal-slot.md)
