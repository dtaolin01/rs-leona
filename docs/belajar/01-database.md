# 1. Database

## Gunanya apa

Menyimpan semua data: dokter, jadwal, pasien, janji temu, order, dan lainnya. Ada **20 tabel** yang sesuai dengan bagian 7 proposal.

## File yang terlibat

- `database/migrations`: 20 file, satu untuk tiap tabel
- `app/Models`: 20 model
- `database/seeders/DatabaseSeeder.php`: data awal
- `database/data/jadwal-dokter.csv`: 138 baris jadwal praktik dari RS

## Daftar tabel

| Kelompok | Tabel |
| --- | --- |
| Dokter | `specialists`, `doctors`, `doctor_schedules`, `doctor_leaves` |
| Layanan | `services`, `room_classes`, `insurance_partners` |
| Pasien | `patients`, `family_members`, `testimonials`, `notifications` |
| Transaksi | `reservations`, `orders`, `payments` |
| Leona AI | `ai_knowledge_bases`, `ai_chat_logs` |
| Admin dan isi situs | `admins`, `articles`, `hospital_settings`, `activity_logs` |

## Relasi utama

```mermaid
erDiagram
  specialists ||--o{ doctors : "punya"
  doctors ||--o{ doctor_schedules : "praktik"
  doctors ||--o{ doctor_leaves : "cuti"
  doctor_schedules ||--o{ reservations : "dipesan"
  patients ||--o{ reservations : "membuat"
  patients ||--o{ family_members : "mendaftarkan"
  family_members |o--o{ reservations : "untuk"
  patients ||--o{ orders : "memesan"
  services ||--o{ orders : "dipesan"
  orders ||--o| payments : "dibayar"
  reservations ||--o| payments : "dibayar"
```

Cara membacanya: satu spesialis punya banyak dokter, satu dokter punya banyak jadwal, dan satu reservasi punya paling banyak satu pembayaran.

**Kenapa reservasi terhubung ke jadwal, bukan langsung ke dokter?** Kuota dihitung per sesi praktik. Dari jadwal, dokternya tetap bisa diketahui: reservasi → jadwal → dokter → spesialis.

## Kode penting

**Migration** menentukan kolom dan aturannya.

`database/migrations/2026_12_31_000010_create_reservations_table.php`

```php
$table->increments('id');
$table->unsignedInteger('patient_id');
$table->foreign('patient_id')->references('id')->on('patients')->cascadeOnDelete();
$table->unsignedInteger('family_member_id')->nullable();
$table->foreign('family_member_id')->references('id')->on('family_members')->nullOnDelete();
$table->unsignedInteger('doctor_schedule_id');
$table->foreign('doctor_schedule_id')->references('id')->on('doctor_schedules')->restrictOnDelete();
$table->date('reservation_date');
$table->time('reservation_time');
$table->string('queue_number', 10);
$table->text('complaint')->nullable();
$table->enum('guarantor', ['umum', 'bpjs', 'asuransi']);
$table->unsignedInteger('insurance_partner_id')->nullable();
$table->foreign('insurance_partner_id')->references('id')->on('insurance_partners')->restrictOnDelete();
$table->string('policy_number', 30)->nullable();
$table->enum('status', ['menunggu', 'dikonfirmasi', 'selesai', 'dibatalkan'])->default('menunggu');
$table->enum('created_by', ['pasien', 'admin'])->default('pasien');
$table->dateTime('created_at')->useCurrent();
$table->index(['doctor_schedule_id', 'reservation_date']);
```

- `nullable()`: boleh kosong, misalnya `family_member_id` bila janji untuk diri sendiri.
- `foreign(...)->references('id')->on(...)`: nilainya harus benar-benar ada di tabel tujuan.
- `cascadeOnDelete`: bila induk dihapus, anaknya ikut terhapus. `restrictOnDelete`: induk **tidak boleh** dihapus selama masih dipakai. `nullOnDelete`: kolomnya dikosongkan.
- `enum(...)`: hanya menerima pilihan yang disebutkan.
- `index(...)`: mempercepat pencarian menurut jadwal dan tanggal.

**Relasi di model.**

`app/Models/Reservation.php`

```php
public function schedule(): BelongsTo
{
    return $this->belongsTo(DoctorSchedule::class, 'doctor_schedule_id');
}
```

`$reservation->schedule->doctor->name` sekarang bisa dipakai tanpa menulis SQL JOIN.

**Seeder** membaca file CSV dari RS.

`database/seeders/DatabaseSeeder.php`

```php
while ([, $name, $specialist, $day, $start, $end, $photo] = fgetcsv($file, escape: '')) {
    // Nomor SIP dan jenis kelamin tidak ada di data sumber; dilengkapi admin lewat menu Dokter.
    $doctor = Doctor::firstOrCreate(['name' => $name], [
        'specialist_id' => $specialists[$specialist], 'photo' => $photo ?: null, 'sip_number' => '-',
    ]);
    // Data sumber hanya berisi jam praktik, jadi slot 15 menit dan kuotanya adalah asumsi.
    $minutes = (strtotime($end) - strtotime($start)) / 60;
    $doctor->schedules()->create(['day' => $day, 'start_time' => $start, 'end_time' => $end, 'slot_minutes' => 15, 'quota' => intdiv((int) $minutes, 15)]);
}
```

`firstOrCreate` penting: satu dokter muncul di banyak baris (satu baris per hari), tetapi hanya dibuat sekali.

## Semua data lewat Eloquent

Kode aplikasi tidak memakai `DB::table()`, `DB::select()`, atau SQL mentah. Semua lewat model:

| Kebutuhan | Cara di proyek ini |
| --- | --- |
| Mengambil data | `Doctor::where('is_active', true)->get()` |
| Mengambil data berelasi | `$patient->reservations()->latest()->get()` |
| Menyimpan dan mengubah | `Reservation::create([...])`, `$order->update([...])` |
| Beberapa langkah sekaligus | `Reservation::resolveConnection()->transaction(...)` |
| Validasi data ada atau unik | `'exists:'.Doctor::class.',id'` |

Di balik layar Eloquent tetap mengirim SQL ke MySQL. Bedanya, kita menulisnya dalam bentuk model dan relasi, dan nilainya otomatis dipisahkan dari perintah sehingga aman dari SQL injection.

## Eager loading dan masalah N+1

```php
// Boros: 1 query untuk dokter + 1 query lagi untuk SETIAP dokter
foreach (Doctor::all() as $d) { echo $d->specialist->name; }

// Hemat: hanya 2 query, berapa pun jumlah dokternya
foreach (Doctor::with('specialist')->get() as $d) { echo $d->specialist->name; }
```

Karena itu di controller sering terlihat `with(...)` atau `load(...)`.

## Coba sendiri

1. Lihat kondisi semua migration: `php artisan migrate:status`
2. Di `php artisan tinker`, lihat SQL yang dihasilkan Laravel:
   ```php
   App\Models\Doctor::where('is_active', true)->toSql();
   ```
3. Buka panel admin, coba hapus dokter yang punya janji temu. Muncul pesan bahwa datanya masih dipakai. Itulah `restrictOnDelete` bekerja.
4. Kembalikan data ke awal: `php artisan migrate:fresh --seed`. **Semua data terhapus**, jadi hanya untuk latihan.

## Pertanyaan yang mungkin muncul

**Kenapa pembayaran dibuat tabel sendiri?**
Pembayaran bisa untuk order atau reservasi. Kolom `order_id` dan `reservation_id` masing-masing unik, jadi satu transaksi tidak bisa punya dua catatan pembayaran.

**Apa yang menjaga pembayaran hanya milik order ATAU reservasi?**
Kode di `app/Http/Controllers/Admin/PaymentController.php` selalu membuatnya lewat salah satu pemilik. Database sendiri belum melarang keduanya terisi bersamaan. Kalau ingin lebih ketat, bisa ditambah *check constraint*.

**Kenapa pasien tidak bisa dihapus?**
Riwayat kunjungannya harus tetap ada. Admin hanya bisa menonaktifkan akun.

---

[← Sebelumnya](00-dasar.md) | [Daftar isi](README.md) | [Berikutnya →](02-masuk-otp.md)
