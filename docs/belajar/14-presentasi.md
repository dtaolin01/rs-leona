# 14. Latihan presentasi

## Kalimat pembuka (30 detik)

> Pasien biasanya harus menelepon atau datang ke loket hanya untuk tahu jadwal dokter. Website RS Leona menyatukan jadwal, janji temu, pemesanan layanan, dan asisten tanya jawab di satu tempat, serta memberi admin satu panel untuk mengelola semuanya.

Ucapkan dengan kata-katamu sendiri, jangan dihafal persis.

## Skenario demo (sekitar 7 menit)

| Menit | Yang ditunjukkan | Yang dijelaskan |
| --- | --- | --- |
| 0–1 | Beranda dan jadwal mingguan | Data dokter dan jadwal asli dari RS |
| 1–2 | Tanya Leona: "anak saya demam" → pilih dokter | Keluhan dicocokkan ke poli, slot dihitung saat itu |
| 2–4 | Masuk dengan OTP, selesaikan janji temu | 4 langkah, nomor antrean |
| 4–5 | Ketik "ayah saya kejang" | Darurat selalu diarahkan ke IGD |
| 5–6 | Admin: konfirmasi reservasi, catat pembayaran | Status dan notifikasi |
| 6–7 | Laporan dan log aktivitas | Rekap dan jejak perubahan |

**Persiapan**
- Reset data sehari sebelumnya, lalu buat beberapa janji supaya dashboard tidak kosong. Di server butuh `--force`, dan semua data lama terhapus.
- Siapkan dua jendela browser: satu pasien, satu admin.
- Siapkan versi di laptop sebagai cadangan bila internet mati.
- Jangan tampilkan `.env` atau Terminal yang memuat password di layar.

## Pertanyaan inti

**1. Jelaskan alur dari pasien menekan Konfirmasi sampai nomor antrean keluar.**
Form dikirim ke `ReservationController@store` → divalidasi `ReservationRequest` → `BookingService::book()` mengunci baris, mengecek ulang slot, lalu menyimpan → notifikasi dicatat → tiket ditampilkan. ([Bab 4](04-janji-temu.md))

**2. Bagaimana mencegah dua pasien memesan slot yang sama?**
Transaksi dan `lockForUpdate()`. Permintaan kedua menunggu, lalu mendapati slotnya penuh. ([Bab 4](04-janji-temu.md))

**3. Apakah AI-nya sungguhan?**
Jawab sesuai mode yang aktif. Tanpa API key: chatbot berbasis kata kunci. Dengan API key: model Claude, yang jawabannya dibatasi basis jawaban RS. ([Bab 6](06-leona-ai.md))

**4. Kenapa 20 tabel, tidak 10?**
Sepuluh kelompok data di proposal awal dikembangkan karena fitur di mockup membutuhkannya, misalnya cuti dokter, anggota keluarga, dan notifikasi. ([Bab 1](01-database.md))

**5. Relasi apa yang paling penting?**
Spesialis → dokter → jadwal → reservasi ← pasien. ([Bab 1](01-database.md))

**6. Bagaimana kamu memastikan pasien tidak melihat data orang lain?**
Semua pencarian dimulai dari pasien yang sedang masuk, sehingga ID milik orang lain menghasilkan 404. ([Bab 7](07-akun-pasien.md))

**7. Apa itu middleware? Sebutkan contohnya.**
Pemeriksaan sebelum controller berjalan. Contohnya `EnsurePatientActive`, yang mengeluarkan pasien yang dinonaktifkan. ([Bab 2](02-masuk-otp.md))

**8. Apa manfaat `CrudController`?**
Belasan menu admin memakai satu kode dasar. Perbaikan di satu tempat berlaku untuk semuanya. ([Bab 9](09-panel-admin.md))

**9. Apa kelemahan sistem ini?**
OTP belum lewat WhatsApp, NIK belum dienkripsi, semua admin berhak sama, dan testimoni tampil tanpa persetujuan. ([Bab 12](12-keamanan.md))

**10. Apa yang akan dikembangkan berikutnya?**
WhatsApp sungguhan, peran admin, integrasi BPJS, pembayaran online, dan hasil lab.

**11. Siapa mengerjakan apa?**
Jawab sesuai kenyataan. Sebaiknya masing-masing tetap paham alur bagian temannya.

**12. Apakah kalian memakai bantuan AI saat membuatnya?**
Jawab jujur sesuai aturan kelas. Yang dinilai biasanya pemahaman, jadi siapkan satu fitur yang bisa kamu jelaskan baris demi baris.

## Uji diri tanpa melihat panduan

- [ ] Saya bisa menggambar relasi lima tabel utama
- [ ] Saya bisa menjelaskan lima syarat sebuah slot dianggap kosong
- [ ] Saya bisa menunjukkan file tempat nomor antrean dibuat
- [ ] Saya bisa menjelaskan urutan Leona memilih jawaban
- [ ] Saya bisa menambah satu kolom di tabel daftar dokter admin
- [ ] Saya bisa menjelaskan bedanya `migrate` dan `migrate:fresh`
- [ ] Saya bisa menyebut tiga keterbatasan sistem ini
- [ ] Saya bisa menjalankan tes dan membaca hasilnya

---

[← Sebelumnya](13-tes-deploy.md) | [Daftar isi](README.md)
