<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReservationRequest;
use App\Models\ActivityLog;
use App\Models\Doctor;
use App\Models\InsurancePartner;
use App\Models\Patient;
use App\Models\Reservation;
use App\Services\BookingService;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    /** Status berikutnya yang boleh dipilih admin. */
    public const NEXT = ['menunggu' => ['dikonfirmasi', 'dibatalkan'], 'dikonfirmasi' => ['selesai', 'dibatalkan'], 'selesai' => [], 'dibatalkan' => []];

    public function __construct(private BookingService $booking, private NotificationService $notifications) {}

    public function index(Request $request)
    {
        $reservations = Reservation::with('patient', 'familyMember', 'schedule.doctor.specialist', 'payment')
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->query('tanggal'), fn ($q, $date) => $q->whereDate('reservation_date', $date))
            ->when($request->query('cari'), fn ($q, $term) => $q->where(fn ($q) => $q
                ->where('queue_number', 'like', "%{$term}%")
                ->orWhereRelation('patient', 'full_name', 'like', "%{$term}%")
                ->orWhereRelation('familyMember', 'full_name', 'like', "%{$term}%")))
            ->orderByDesc('reservation_date')->orderBy('reservation_time')->paginate(15)->withQueryString();

        return view('admin.reservations.index', ['reservations' => $reservations]);
    }

    public function create()
    {
        return view('admin.reservations.create', [
            'patients' => Patient::where('is_active', true)->with('familyMembers')->orderBy('full_name')->get(),
            'doctors' => Doctor::active()->with('specialist')->orderBy('name')->get(),
            'insurers' => InsurancePartner::where('is_active', true)->where('type', '!=', 'bpjs')->get(),
        ]);
    }

    public function store(ReservationRequest $request)
    {
        $reservation = $this->booking->book(Patient::findOrFail($request->patient_id), $request->validated(), 'admin');
        $this->notifications->reservationCreated($reservation);
        ActivityLog::record('create', $reservation, "Reservasi {$reservation->queue_number} untuk {$reservation->visitorName()}");

        return redirect()->route('admin.reservasi.show', $reservation->id)->with('success', "Reservasi dibuat. Nomor antrean {$reservation->queue_number}.");
    }

    public function show(int $id)
    {
        $reservation = Reservation::with('patient', 'familyMember', 'schedule.doctor.specialist', 'insurancePartner', 'payment.admin', 'notifications')->findOrFail($id);

        return view('admin.reservations.show', ['reservation' => $reservation, 'next' => self::NEXT[$reservation->status]]);
    }

    public function status(Request $request, int $id)
    {
        $reservation = Reservation::findOrFail($id);
        $data = $request->validate(['status' => ['required', 'in:'.implode(',', array_keys(Reservation::STATUSES))]]);
        if (! in_array($data['status'], self::NEXT[$reservation->status])) {
            return back()->with('error', 'Status tidak bisa diubah ke pilihan itu.');
        }

        $data['status'] === 'dibatalkan' ? $this->booking->cancel($reservation) : $reservation->update($data);
        $this->notifications->reservationStatus($reservation);
        ActivityLog::record('status', $reservation, "Status reservasi {$reservation->queue_number} menjadi {$reservation->status}");

        return back()->with('success', 'Status reservasi diperbarui.');
    }
}
