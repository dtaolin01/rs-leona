# 3. Jadwal dokter dan slot

## Gunanya apa

Menjawab satu pertanyaan: **jam berapa saja dokter ini masih bisa dipesan?** Jawabannya dipakai oleh form janji temu, form admin, ubah jadwal, dan Leona AI.

## File yang terlibat

| File | Tugasnya |
| --- | --- |
| `app/Services/BookingService.php` | Menghitung tanggal dan slot |
| `app/Models/DoctorSchedule.php` | Hari, jam, lama slot, kuota |
| `app/Models/DoctorLeave.php` | Masa cuti |
| `app/Http/Controllers/PublicController.php` | Halaman jadwal mingguan dan data untuk JavaScript |
| `resources/views/public/timetable.blade.php` | Tabel jadwal mingguan di `/jadwal` |

## Slot tidak disimpan di database

Yang disimpan hanya aturannya: *"Senin, 10.00 sampai 12.00, tiap 15 menit, kuota 8"*. Daftar jam dihitung saat dibutuhkan. Keuntungannya: saat admin mengubah jam praktik, slot langsung ikut berubah tanpa membersihkan data lama.

## Sebuah slot kosong bila

1. Hari itu sesuai hari praktik dokter dan jadwalnya aktif.
2. Tanggalnya tidak masuk masa cuti.
3. Belum ada janji temu aktif di jam itu.
4. Jumlah janji temu di sesi itu belum mencapai kuota.
5. Jamnya belum lewat.

## Kode penting

**Mencari sesi praktik pada satu tanggal** (syarat 1 dan 2).

`app/Services/BookingService.php`

```php
private function schedulesOn(Doctor $doctor, string $date): Collection
{
    if ($date < today()->toDateString() || $doctor->isOnLeave($date)) {
        return collect();
    }
    $day = DoctorSchedule::DAYS[Carbon::parse($date)->dayOfWeekIso - 1];

    return $doctor->schedules->where('is_active', true)->where('day', $day)->values();
}
```

`dayOfWeekIso` bernilai 1 untuk Senin sampai 7 untuk Minggu. Dikurangi 1, hasilnya cocok dengan urutan di `DoctorSchedule::DAYS`.

**Membuat daftar slot** (syarat 3, 4, dan 5).

`app/Services/BookingService.php`

```php
public function slots(Doctor $doctor, string $date): Collection
{
    return $this->schedulesOn($doctor, $date)->flatMap(function (DoctorSchedule $schedule) use ($date) {
        $taken = $this->activeReservations($schedule, $date)->pluck('reservation_time')->map(fn ($t) => substr($t, 0, 5));
        $quotaFull = $taken->count() >= $schedule->quota;

        $slots = [];
        $time = Carbon::parse("$date {$schedule->start_time}");
        $end = Carbon::parse("$date {$schedule->end_time}");
        while ($time->copy()->addMinutes($schedule->slot_minutes)->lte($end)) {
            $value = $time->format('H:i');
            $slots[] = [
                'schedule_id' => $schedule->id,
                'time' => $value,
                'label' => $time->format('H.i'),
                'available' => ! $quotaFull && ! $taken->contains($value) && $time->isFuture(),
            ];
            $time->addMinutes($schedule->slot_minutes);
        }

        return $slots;
    })->sortBy('time')->values();
}
```

Cara membacanya:
- Ambil jam yang sudah terisi (`$taken`).
- Mulai dari jam buka, maju sebanyak `slot_minutes`, berhenti bila slot berikutnya melewati jam tutup.
- Slot yang penuh **tetap dikirim** dengan `available = false`, supaya pasien melihat jam itu ada tetapi sudah terisi.
- `flatMap` menggabungkan beberapa sesi. Ada dokter yang praktik pagi dan sore di hari yang sama.

**Memeriksa cuti.**

`app/Models/Doctor.php`

```php
public function isOnLeave(string $date): bool
{
    return $this->leaves->contains(fn ($l) => $l->start_date->toDateString() <= $date && $l->end_date->toDateString() >= $date);
}
```

## Data untuk JavaScript

Dua alamat ini mengembalikan JSON, bukan halaman:

- `/dokter/1/tanggal`: tanggal praktik 4 minggu ke depan
- `/dokter/1/slot?date=2027-01-04`: daftar jam pada tanggal itu

Halaman Buat Janji memanggilnya lewat `fetch`, jadi jam kosong tampil tanpa memuat ulang halaman.

## Coba sendiri

1. Buka `/dokter/1/tanggal` langsung di browser dan baca isinya.
2. Di admin, buka **Jadwal Dokter**, ubah lama slot satu jadwal dari 15 menjadi 30 menit. Lihat jumlah jam di halaman Buat Janji berkurang setengah.
3. Tambahkan **Cuti Dokter** untuk minggu depan. Tanggalnya hilang dari pilihan.
4. Ubah kuota satu jadwal menjadi 1, buat satu janji, lalu lihat semua slot lain di sesi itu menjadi penuh.

## Pertanyaan yang mungkin muncul

**Dari mana angka 15 menit?**
Data RS hanya berisi jam praktik. Lama slot 15 menit dan kuotanya adalah asumsi kami, dan admin bisa mengubahnya per jadwal.

**Bagaimana bila dokter cuti mendadak, padahal sudah ada janji?**
Slot baru langsung tertutup, tetapi janji yang sudah ada tidak dibatalkan otomatis. Admin membatalkannya dari menu Reservasi dan pasien mendapat notifikasi.

---

[← Sebelumnya](02-masuk-otp.md) | [Daftar isi](README.md) | [Berikutnya →](04-janji-temu.md)
