<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = $this->period($request);
        $reservations = $this->reservations($from, $to)->get();
        $orders = $this->orders($from, $to)->get();
        $paid = $reservations->pluck('payment')->concat($orders->pluck('payment'))->filter(fn ($p) => $p?->status === 'lunas');

        return view('admin.report', [
            'from' => $from,
            'to' => $to,
            'reservationStatus' => $reservations->countBy('status'),
            'orderStatus' => $orders->countBy('status'),
            'perPoli' => $reservations->where('status', '!=', 'dibatalkan')->countBy(fn ($r) => $r->schedule->doctor->specialist->name)->sortDesc(),
            'perService' => $orders->where('status', '!=', 'dibatalkan')->groupBy('service.name')->map(fn ($g) => ['count' => $g->sum('quantity'), 'total' => $g->sum('total_price')])->sortByDesc('total'),
            'perMethod' => $paid->groupBy('method')->map(fn ($g) => $g->sum('amount')),
            'income' => $paid->sum('amount'),
            'guarantors' => $reservations->where('status', '!=', 'dibatalkan')->countBy('guarantor'),
        ]);
    }

    public function export(Request $request, string $type)
    {
        [$from, $to] = $this->period($request);
        if ($type === 'reservasi') {
            $header = ['Antrean', 'Tanggal', 'Jam', 'Pasien', 'Dokter', 'Poli', 'Penjamin', 'Status', 'Tagihan', 'Status bayar'];
            $rows = $this->reservations($from, $to)->get()->map(fn ($r) => [
                $r->queue_number, $r->reservation_date->toDateString(), substr($r->reservation_time, 0, 5), $r->visitorName(), $r->schedule->doctor->name,
                $r->schedule->doctor->specialist->name, Reservation::GUARANTORS[$r->guarantor], Reservation::STATUSES[$r->status],
                $r->payment ? (int) $r->payment->amount : '', $r->payment ? Payment::STATUSES[$r->payment->status] : '',
            ]);
        } else {
            $header = ['Kode', 'Tanggal', 'Pasien', 'Layanan', 'Jumlah', 'Total', 'Status', 'Status bayar', 'Cara bayar'];
            $rows = $this->orders($from, $to)->get()->map(fn ($o) => [
                $o->order_code, $o->scheduled_date->toDateString(), $o->patient->full_name, $o->service->name, $o->quantity, (int) $o->total_price,
                Order::STATUSES[$o->status], $o->payment ? Payment::STATUSES[$o->payment->status] : '', $o->payment?->method ? Payment::METHODS[$o->payment->method] : '',
            ]);
        }

        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\u{FEFF}"); // supaya Excel membaca huruf dengan benar
            foreach ([$header, ...$rows] as $row) {
                // Teks yang diawali tanda rumus diberi kutip agar tidak dijalankan Excel.
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t]/', $v) ? "'{$v}" : $v, $row), ',', '"', '');
            }
            fclose($out);
        }, "laporan-{$type}-{$from->toDateString()}-{$to->toDateString()}.csv", ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    private function period(Request $request): array
    {
        $data = $request->validate(['dari' => ['nullable', 'date_format:Y-m-d'], 'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari']], [], ['dari' => 'tanggal awal', 'sampai' => 'tanggal akhir']);

        return [Carbon::parse($data['dari'] ?? today()->startOfMonth()), Carbon::parse($data['sampai'] ?? today()->endOfMonth())];
    }

    private function reservations(Carbon $from, Carbon $to)
    {
        return Reservation::with('patient', 'familyMember', 'schedule.doctor.specialist', 'payment')
            ->whereDate('reservation_date', '>=', $from)->whereDate('reservation_date', '<=', $to)->orderBy('reservation_date')->orderBy('reservation_time');
    }

    private function orders(Carbon $from, Carbon $to)
    {
        return Order::with('patient', 'service', 'payment')
            ->whereDate('scheduled_date', '>=', $from)->whereDate('scheduled_date', '<=', $to)->orderBy('scheduled_date');
    }
}
