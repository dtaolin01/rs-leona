<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiChatLog;
use App\Models\Order;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\RoomClass;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $week = collect(range(0, 6))->map(function ($i) {
            $date = today()->addDays($i);

            return ['label' => tanggal($date, 'ddd D'), 'total' => Reservation::whereDate('reservation_date', $date)->where('status', '!=', 'dibatalkan')->count()];
        });

        return view('admin.dashboard', [
            'stats' => [
                ['Janji temu hari ini', Reservation::whereDate('reservation_date', today())->where('status', '!=', 'dibatalkan')->count(), 'admin.reservasi.index', ['tanggal' => today()->toDateString()]],
                ['Order untuk hari ini', Order::whereDate('scheduled_date', today())->where('status', '!=', 'dibatalkan')->count(), 'admin.order.index', ['tanggal' => today()->toDateString()]],
                ['Pasien aktif', Patient::where('is_active', true)->count(), 'admin.pasien.index', []],
                ['Tempat tidur kosong', (int) RoomClass::sum('available_beds'), 'admin.kamar.index', []],
            ],
            'todo' => [
                ['reservasi menunggu konfirmasi', Reservation::where('status', 'menunggu')->count(), route('admin.reservasi.index', ['status' => 'menunggu'])],
                ['order menunggu diproses', Order::where('status', 'menunggu')->count(), route('admin.order.index', ['status' => 'menunggu'])],
                ['order belum dibayar', Payment::where('status', 'belum_bayar')->whereNotNull('order_id')->count(), route('admin.order.index', ['bayar' => 'belum_bayar'])],
                ['pertanyaan belum terjawab Leona AI', AiChatLog::where('is_answered', false)->count(), route('admin.chat.index', ['terjawab' => '0'])],
            ],
            'week' => $week,
            'today' => Reservation::with('patient', 'familyMember', 'schedule.doctor.specialist')->whereDate('reservation_date', today())->orderBy('reservation_time')->take(10)->get(),
        ]);
    }
}
