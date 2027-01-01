# Panduan belajar RS Leona

Panduan ini menjelaskan website RS Leona **per fitur**. Setiap halaman memakai susunan yang sama:

1. **Gunanya apa** dan siapa yang memakainya
2. **File yang terlibat**
3. **Alurnya**, langkah demi langkah
4. **Kode penting** dan penjelasannya (diambil langsung dari proyek ini)
5. **Coba sendiri**, latihan kecil untuk membuktikan
6. **Pertanyaan yang mungkin muncul** saat presentasi, beserta jawabannya

Belum pernah memasang proyek ini? Ikuti dulu [README utama](../../README.md).

## Daftar isi

| No | Topik | Yang dipelajari |
| --- | --- | --- |
| 0 | [Dasar: cara kerja Laravel di proyek ini](00-dasar.md) | Route, controller, model, view, service |
| 1 | [Database](01-database.md) | 20 tabel, relasi, migration, seeder |
| 2 | [Daftar dan masuk dengan OTP](02-masuk-otp.md) | Validasi, sesi, kode sekali pakai |
| 3 | [Jadwal dokter dan slot](03-jadwal-slot.md) | Jam praktik, cuti, kuota, jam kosong |
| 4 | [Janji temu](04-janji-temu.md) | Form 4 langkah, nomor antrean, transaksi |
| 5 | [Order dan pembayaran](05-order-pembayaran.md) | Status order, pencatatan kasir |
| 6 | [Leona AI](06-leona-ai.md) | Kata kunci, basis jawaban, Claude API |
| 7 | [Akun pasien](07-akun-pasien.md) | Keluarga, testimoni, notifikasi, profil |
| 8 | [Halaman publik](08-halaman-publik.md) | Beranda, pencarian dokter, artikel |
| 9 | [Panel admin](09-panel-admin.md) | CRUD bersama, log aktivitas, pengaturan |
| 10 | [Laporan dan dashboard](10-laporan.md) | Rekap, grafik, ekspor CSV |
| 11 | [Tampilan, JavaScript, dan bahasa](11-tampilan.md) | Blade, komponen, CSS, ID/EN |
| 12 | [Keamanan](12-keamanan.md) | Hak akses, CSRF, batas percobaan |
| 13 | [Tes dan pemasangan](13-tes-deploy.md) | PHPUnit, hosting, pembaruan |
| 14 | [Latihan presentasi](14-presentasi.md) | Skenario demo dan tanya jawab |

## Urutan belajar yang disarankan

- **Waktu sempit:** baca 0, 1, 4, 6, lalu 14. Itu fitur yang paling mungkin ditanyakan.
- **Darren (backend):** 0, 1, 2, 3, 4, 5, 10, 12.
- **Beneedrick (frontend, Leona AI, data master):** 0, 1, 6, 8, 9, 11.
- **Berdua:** 13 dan 14, lalu saling bertanya tanpa melihat panduan.

## Cara belajar yang paling cepat

1. Jalankan situsnya dan **pakai fiturnya dulu** sebagai pasien atau admin.
2. Buka halaman panduan fitur itu, lalu buka file aslinya di VS Code berdampingan.
3. Kerjakan bagian **Coba sendiri**. Mengubah satu angka lalu melihat akibatnya lebih membekas daripada membaca berulang.
4. Jelaskan ulang dengan kata-katamu sendiri. Kalau tersendat, di situlah yang perlu dibaca lagi.

Sebelum mencoba mengubah kode, buat cabang latihan supaya versi aslinya aman:

```bash
git switch -c latihan
# ... ubah apa saja ...
git restore .          # batalkan semua perubahan
git switch main        # kembali ke versi asli
```

> Bila kode berubah, potongan kode di panduan ini tidak ikut berubah sendiri. Yang benar selalu file aslinya.
