# 4. Janji temu

## Gunanya apa

Fitur utama website. Pasien memilih poli, dokter, tanggal, dan jam, lalu mendapat **nomor antrean**. Setelah itu janji bisa dijadwal ulang, dibatalkan, dicetak, atau dimasukkan ke kalender.

## File yang terlibat

| File | Tugasnya |
| --- | --- |
| `app/Http/Controllers/Patient/ReservationController.php` | Menerima permintaan pasien |
| `app/Http/Requests/ReservationRequest.php` | Validasi isian |
| `app/Services/BookingService.php` | `book()`, `reschedule()`, `cancel()` |
| `resources/views/patient/reservations/create.blade.php` | Form 4 langkah |
| `public/js/app.js` | Perpindahan langkah dan pemuatan jam |
| `app/Http/Controllers/Admin/ReservationController.php` | Admin membuat dan memproses reservasi |

## Alurnya

```mermaid
flowchart TD
  A[1. Poli dan dokter] --> B[2. Tanggal dan jam]
  B --> C[3. Data dan penjamin]
  C --> D[4. Konfirmasi]
  D --> E{Validasi lolos?}
  E -- Tidak --> C
  E -- Ya --> F{Slot masih kosong?}
  F -- Tidak --> B
  F -- Ya --> G[Simpan + nomor antrean]
  G --> H[Notifikasi dan tiket]
```

Perubahan statusnya:

```mermaid
stateDiagram-v2
  [*] --> menunggu: dibuat pasien
  [*] --> dikonfirmasi: dibuat admin
  menunggu --> dikonfirmasi: admin konfirmasi
  dikonfirmasi --> selesai: setelah diperiksa
  menunggu --> dibatalkan
  dikonfirmasi --> dibatalkan
  dikonfirmasi --> menunggu: pasien ubah jadwal
```

## Kode penting

**Controller-nya pendek**, karena validasi dan aturan ada di tempat lain.

`app/Http/Controllers/Patient/ReservationController.php`

```php
public function store(ReservationRequest $request, BookingService $booking, NotificationService $notifications)
{
    $reservation = $booking->book($request->user('patient'), $request->validated());
    $notifications->reservationCreated($reservation);

    return redirect()->route('akun.reservasi.show', $reservation->id)->with('booked', true);
}
```

**Inti fitur ini: `book()`.**

`app/Services/BookingService.php`

```php
public function book(Patient $patient, array $data, string $createdBy = 'pasien'): Reservation
{
    $doctor = Doctor::active()->with('schedules', 'leaves')->findOrFail($data['doctor_id']);

    return Reservation::resolveConnection()->transaction(function () use ($patient, $doctor, $data, $createdBy) {
        // Harus jadi perintah pertama: MySQL memakai data lama bila ada pembacaan lain sebelum kunci didapat.
        $specialist = Specialist::lockForUpdate()->findOrFail($doctor->specialist_id);

        if (! $patient->is_active) {
            throw ValidationException::withMessages(['patient_id' => 'Akun pasien ini dinonaktifkan. Hubungi call center.']);
        }

        $slot = $this->slots($doctor, $data['date'])->firstWhere('time', $data['time']);
        if (! $slot || ! $slot['available']) {
            throw ValidationException::withMessages(['time' => 'Slot ini baru saja penuh atau tidak tersedia. Pilih jam lain.']);
        }

        $duplicate = Reservation::where('patient_id', $patient->id)
            ->where('family_member_id', $data['family_member_id'] ?? null)
            ->whereDate('reservation_date', $data['date'])
            ->where('status', '!=', 'dibatalkan')
            ->whereHas('schedule', fn ($q) => $q->where('doctor_id', $doctor->id))
            ->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['date' => 'Pasien ini sudah punya janji dengan dokter yang sama di tanggal tersebut.']);
        }

        return Reservation::create([
            'patient_id' => $patient->id,
            'family_member_id' => $data['family_member_id'] ?? null,
            'doctor_schedule_id' => $slot['schedule_id'],
            'reservation_date' => $data['date'],
            'reservation_time' => $data['time'],
            'queue_number' => $this->nextQueueNumber($specialist, $data['date']),
            'complaint' => $data['complaint'] ?? null,
            'guarantor' => $data['guarantor'],
            'insurance_partner_id' => $data['guarantor'] === 'umum' ? null : $data['insurance_partner_id'],
            'policy_number' => $data['guarantor'] === 'umum' ? null : $data['policy_number'],
            'status' => $createdBy === 'admin' ? 'dikonfirmasi' : 'menunggu',
            'created_by' => $createdBy,
        ]);
    });
}
```

Dijelaskan per bagian:

1. **`Reservation::resolveConnection()->transaction(...)`**: memakai koneksi database milik model. Semua langkah berhasil bersama atau batal bersama.
2. **`lockForUpdate()`**: mengunci baris spesialis. Bila dua pasien menekan Konfirmasi pada saat yang sama, yang kedua **menunggu** sampai yang pertama selesai.
3. **Slot dicek ulang**: pasien kedua sekarang melihat slotnya sudah terisi dan ditolak dengan pesan yang jelas.
4. **Cek dobel**: orang yang sama tidak bisa punya dua janji dengan dokter yang sama di hari yang sama.
5. **Penjamin umum** mengosongkan data asuransi, supaya tidak ada sisa isian.

> Penguncian harus menjadi perintah pertama di dalam transaksi. Secara bawaan MySQL memakai "foto" data dari pembacaan pertama, jadi membaca data lain sebelum kunci didapat bisa membuat kode melihat data lama. Kasus ini pernah ditemukan saat pengembangan, lalu diuji dengan 12 pemesanan serentak ke satu slot: hanya 1 yang berhasil.

**Nomor antrean.**

`app/Services/BookingService.php`

```php
private function nextQueueNumber(Specialist $specialist, string $date): string
{
    $last = Reservation::whereDate('reservation_date', $date)
        ->whereHas('schedule.doctor', fn ($q) => $q->where('specialist_id', $specialist->id))
        ->max('queue_number');
    $next = $last ? (int) substr($last, 2) + 1 : 1;

    return chr(65 + ($specialist->id - 1) % 26).'-'.str_pad((string) $next, 3, '0', STR_PAD_LEFT);
}
```

Huruf menunjukkan poli, angkanya berurutan per poli per hari. Contoh `A-003` adalah pasien ketiga di poli pertama (Anak) hari itu. Angkanya urutan **pendaftaran**, bukan urutan jam.

**Validasi penjamin.**

`app/Http/Requests/ReservationRequest.php`

```php
public function rules(): array
{
    $forAdmin = $this->routeIs('admin.*');
    $patientId = $forAdmin ? $this->input('patient_id') : $this->user('patient')->id;
    $types = $this->input('guarantor') === 'bpjs' ? ['bpjs'] : ['asuransi_swasta', 'perusahaan'];

    return [
        'patient_id' => [Rule::requiredIf($forAdmin), 'nullable', 'exists:'.Patient::class.',id'],
        'doctor_id' => ['required', Rule::exists(Doctor::class, 'id')->where('is_active', true)],
        'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before:'.today()->addDays(config('leona.booking_days'))->toDateString()],
        'time' => ['required', 'date_format:H:i'],
        'family_member_id' => ['nullable', Rule::exists(FamilyMember::class, 'id')->where('patient_id', $patientId)],
        'complaint' => ['nullable', 'string', 'max:500'],
        'guarantor' => ['required', 'in:umum,bpjs,asuransi'],
        'insurance_partner_id' => ['required_if:guarantor,bpjs,asuransi', 'nullable', Rule::when($this->input('guarantor') !== 'umum', Rule::exists(InsurancePartner::class, 'id')->where('is_active', true)->whereIn('type', $types))],
        'policy_number' => ['required_if:guarantor,bpjs,asuransi', 'nullable', Rule::when($this->input('guarantor') === 'bpjs', 'digits:13', 'alpha_num|max:30')],
    ];
}
```

- `required_if`: nomor kartu hanya wajib bila memakai BPJS atau asuransi.
- `Rule::exists('family_members')->where('patient_id', ...)`: pasien tidak bisa memakai anggota keluarga orang lain walaupun mengubah isi form lewat Inspect Element.

## Form 4 langkah

Keempat langkah sebenarnya ada di **satu halaman dan satu form**. JavaScript hanya menampilkan satu bagian dan menyembunyikan yang lain. Karena itu tidak ada data setengah jadi yang tersimpan di server.

Pemeriksaan di JavaScript gunanya membantu pasien lebih cepat. **Pemeriksaan di server yang menentukan**, sebab JavaScript bisa dimatikan atau diubah pengguna.

## Fitur pendukung

- **Ubah jadwal**: `reschedule()` memakai pengecekan slot yang sama. Nomor antrean baru dibuat bila tanggalnya berubah, dan status kembali ke menunggu.
- **Tambah ke kalender**: fungsi `calendar()` membuat file `.ics` yang dikenali Google Calendar dan iPhone.
- **Pengingat H-1**: perintah `php artisan leona:pengingat` di `routes/console.php`. Di server perlu dijalankan otomatis lewat cron.

## Coba sendiri

1. Buka dua browser dengan dua pasien berbeda. Pilih dokter dan jam yang sama di keduanya, lalu konfirmasi bergantian. Yang kedua ditolak.
2. Di `/janji`, pilih BPJS lalu isi 5 digit. Perhatikan pesan di browser. Validasi yang sama di server diuji di `tests/Feature/RsLeonaTest.php`.
3. Coba buka janji milik orang lain: `/akun/reservasi/1` saat masuk sebagai pasien lain. Hasilnya 404.

## Pertanyaan yang mungkin muncul

**Bagaimana bila dua orang memesan slot yang sama bersamaan?**
Transaksi dan penguncian baris membuat permintaan diproses bergantian. Yang kedua mengecek ulang dan mendapati slotnya penuh.

**Kenapa yang dikunci spesialis, bukan jadwal?**
Nomor antrean dihitung per poli, dan satu poli bisa punya beberapa dokter. Mengunci spesialis melindungi slot sekaligus nomor antrean.

**Kenapa penjamin tidak diverifikasi ke BPJS?**
Itu butuh akses resmi ke sistem BPJS. Website hanya mencatat, dan petugas memeriksa dokumen saat pasien datang.

---

[← Sebelumnya](03-jadwal-slot.md) | [Daftar isi](README.md) | [Berikutnya →](05-order-pembayaran.md)
