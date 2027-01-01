<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReservationRequest;
use App\Models\Doctor;
use App\Models\InsurancePartner;
use App\Models\Specialist;
use App\Services\BookingService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReservationController extends Controller
{
    public function index(Request $request)
    {
        return view('patient.reservations.index', [
            'reservations' => $request->user('patient')->reservations()->with('schedule.doctor.specialist', 'familyMember', 'payment')
                ->orderByDesc('reservation_date')->orderByDesc('reservation_time')->paginate(10),
        ]);
    }

    /** Halaman Buat Janji 4 langkah. Bisa dibuka dengan dokter/tanggal/jam terisi dari Leona AI atau profil dokter. */
    public function create(Request $request)
    {
        return view('patient.reservations.create', [
            'patient' => $request->user('patient')->load('familyMembers'),
            'specialists' => Specialist::whereHas('doctors', fn ($q) => $q->active())->orderBy('id')->get(),
            'doctors' => Doctor::active()->with('specialist', 'schedules')->orderBy('id')->get(),
            'insurers' => InsurancePartner::where('is_active', true)->where('type', '!=', 'bpjs')->get(),
        ]);
    }

    public function store(ReservationRequest $request, BookingService $booking, NotificationService $notifications)
    {
        $reservation = $booking->book($request->user('patient'), $request->validated());
        $notifications->reservationCreated($reservation);

        return redirect()->route('akun.reservasi.show', $reservation->id)->with('booked', true);
    }

    public function show(Request $request, int $id)
    {
        return view('patient.reservations.show', ['reservation' => $this->find($request, $id)]);
    }

    public function editSchedule(Request $request, int $id)
    {
        $reservation = $this->find($request, $id);
        abort_unless($reservation->canBeCancelled(), 404);

        return view('patient.reservations.reschedule', ['reservation' => $reservation]);
    }

    public function reschedule(Request $request, int $id, BookingService $booking, NotificationService $notifications)
    {
        $reservation = $this->find($request, $id);
        abort_unless($reservation->canBeCancelled(), 404);
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before:'.today()->addDays(config('leona.booking_days'))->toDateString()],
            'time' => ['required', 'date_format:H:i'],
        ]);
        $reservation = $booking->reschedule($reservation, $data['date'], $data['time']);
        $notifications->reservationCreated($reservation);

        return redirect()->route('akun.reservasi.show', $id)->with('success', __('Jadwal diubah. Nomor antrean Anda sekarang :no.', ['no' => $reservation->queue_number]));
    }

    public function cancel(Request $request, int $id, BookingService $booking, NotificationService $notifications)
    {
        $reservation = $this->find($request, $id);
        if (! $booking->cancel($reservation)) {
            return back()->with('error', 'Janji temu ini sudah tidak bisa dibatalkan.');
        }
        $notifications->reservationStatus($reservation);

        return back()->with('success', 'Janji temu dibatalkan.');
    }

    /** File .ics untuk tombol "Tambah ke kalender". */
    public function calendar(Request $request, int $id)
    {
        $r = $this->find($request, $id);
        $start = Carbon::parse($r->reservation_date->toDateString().' '.$r->reservation_time);
        $lines = [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//RS Leona//Janji Temu//ID', 'BEGIN:VEVENT',
            "UID:reservasi-{$r->id}@rsleona",
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:'.$start->copy()->utc()->format('Ymd\THis\Z'),
            'DTEND:'.$start->copy()->addMinutes($r->schedule->slot_minutes)->utc()->format('Ymd\THis\Z'),
            "SUMMARY:Janji temu {$this->escape($r->schedule->doctor->name)}",
            "DESCRIPTION:Nomor antrean {$r->queue_number}. Datang 30 menit lebih awal.",
            'LOCATION:'.$this->escape(setting('hospital_name')),
            'END:VEVENT', 'END:VCALENDAR',
        ];

        return response(implode("\r\n", $lines)."\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => "attachment; filename=janji-{$r->queue_number}.ics",
        ]);
    }

    private function escape(string $text): string
    {
        return addcslashes($text, ',;\\');
    }

    private function find(Request $request, int $id)
    {
        return $request->user('patient')->reservations()->with('schedule.doctor.specialist', 'familyMember', 'insurancePartner', 'payment')->findOrFail($id);
    }
}
