<?php

namespace App\Services;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Models\Reservation;
use App\Models\Specialist;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/** Semua aturan reservasi: hari praktik, cuti, slot terisi, kuota, dan nomor antrean. */
class BookingService
{
    /** Tanggal praktik dokter dalam beberapa minggu ke depan. */
    public function dates(Doctor $doctor): Collection
    {
        return collect(range(0, config('leona.booking_days') - 1))
            ->map(fn ($i) => today()->addDays($i)->toDateString())
            ->filter(fn ($date) => $this->schedulesOn($doctor, $date)->isNotEmpty())
            ->map(fn ($date) => [
                'date' => $date,
                'day' => tanggal($date, 'ddd'),
                'label' => tanggal($date, 'D MMM'),
                'full_label' => tanggal($date),
                'available' => $this->slots($doctor, $date)->contains('available', true),
            ])->values();
    }

    /** Slot jam pada satu tanggal; slot penuh tetap dikembalikan dengan available = false. */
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

    /** Slot kosong terdekat, dipakai Leona AI. */
    public function nextSlot(Doctor $doctor): ?array
    {
        $date = $this->dates($doctor)->firstWhere('available', true);

        return $date ? $date + ['slot' => $this->slots($doctor, $date['date'])->firstWhere('available', true)] : null;
    }

    /**
     * Membuat reservasi. Baris spesialis dikunci selama transaksi supaya dua pasien
     * tidak bisa mengambil slot atau nomor antrean yang sama pada saat bersamaan.
     */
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

    /** Memindahkan janji ke slot lain dengan dokter yang sama; nomor antrean dibuat ulang. */
    public function reschedule(Reservation $reservation, string $date, string $time): Reservation
    {
        $doctor = $reservation->schedule->doctor->load('schedules', 'leaves');

        return Reservation::resolveConnection()->transaction(function () use ($reservation, $doctor, $date, $time) {
            $specialist = Specialist::lockForUpdate()->findOrFail($doctor->specialist_id);
            $slot = $this->slots($doctor, $date)->firstWhere('time', $time);
            if (! $slot || ! $slot['available'] || ! $reservation->fresh()->canBeCancelled()) {
                throw ValidationException::withMessages(['time' => 'Slot ini baru saja penuh atau tidak tersedia. Pilih jam lain.']);
            }
            $duplicate = Reservation::whereKeyNot($reservation->id)
                ->where('patient_id', $reservation->patient_id)->where('family_member_id', $reservation->family_member_id)
                ->whereDate('reservation_date', $date)->where('status', '!=', 'dibatalkan')
                ->whereHas('schedule', fn ($q) => $q->where('doctor_id', $doctor->id))->exists();
            if ($duplicate) {
                throw ValidationException::withMessages(['date' => 'Pasien ini sudah punya janji dengan dokter yang sama di tanggal tersebut.']);
            }
            $sameDay = $reservation->reservation_date->toDateString() === $date;
            $reservation->update([
                'doctor_schedule_id' => $slot['schedule_id'],
                'queue_number' => $sameDay ? $reservation->queue_number : $this->nextQueueNumber($specialist, $date),
                'reservation_date' => $date,
                'reservation_time' => $time,
                'status' => 'menunggu',
            ]);

            return $reservation->refresh();
        });
    }

    public function cancel(Reservation $reservation): bool
    {
        if (! $reservation->canBeCancelled()) {
            return false;
        }
        $reservation->update(['status' => 'dibatalkan']);
        $reservation->payment()->where('status', 'belum_bayar')->update(['status' => 'dibatalkan']);

        return true;
    }

    private function schedulesOn(Doctor $doctor, string $date): Collection
    {
        if ($date < today()->toDateString() || $doctor->isOnLeave($date)) {
            return collect();
        }
        $day = DoctorSchedule::DAYS[Carbon::parse($date)->dayOfWeekIso - 1];

        return $doctor->schedules->where('is_active', true)->where('day', $day)->values();
    }

    private function activeReservations(DoctorSchedule $schedule, string $date)
    {
        return Reservation::where('doctor_schedule_id', $schedule->id)
            ->whereDate('reservation_date', $date)
            ->where('status', '!=', 'dibatalkan');
    }

    /** Huruf = poli, angka = nomor terbesar hari itu + 1, mis. A-012. */
    private function nextQueueNumber(Specialist $specialist, string $date): string
    {
        $last = Reservation::whereDate('reservation_date', $date)
            ->whereHas('schedule.doctor', fn ($q) => $q->where('specialist_id', $specialist->id))
            ->max('queue_number');
        $next = $last ? (int) substr($last, 2) + 1 : 1;

        return chr(65 + ($specialist->id - 1) % 26).'-'.str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }
}
