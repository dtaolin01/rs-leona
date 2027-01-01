<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Reservation;
use App\Services\NotificationService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Pembayaran terjadi di kasir; admin hanya mencatat jumlah, cara bayar, dan statusnya. */
class PaymentController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    public function reservation(Request $request, int $id)
    {
        return $this->save($request, Reservation::findOrFail($id));
    }

    public function order(Request $request, int $id)
    {
        return $this->save($request, Order::findOrFail($id));
    }

    private function save(Request $request, Model $owner)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'between:0,9999999999'],
            'method' => ['nullable', 'required_if:status,lunas', 'in:'.implode(',', array_keys(Payment::METHODS))],
            'status' => ['required', 'in:'.implode(',', array_keys(Payment::STATUSES))],
        ], ['method.required_if' => 'Pilih cara bayar untuk pembayaran yang sudah lunas.']);

        $payment = $owner->payment()->firstOrNew();
        $wasPaid = $payment->status === 'lunas';
        $payment->fill($data + ['admin_id' => auth('admin')->id()]);
        $payment->paid_at = $data['status'] === 'lunas' ? ($payment->paid_at ?? now()) : null;
        $payment->save();

        $name = $owner instanceof Order ? "order {$owner->order_code}" : "janji temu {$owner->queue_number}";
        if ($data['status'] === 'lunas' && ! $wasPaid) {
            $this->notifications->send(
                $owner->patient, 'status_bayar', "Pembayaran {$name} sebesar ".rupiah($payment->amount).' sudah lunas. Terima kasih.',
                reservation: $owner instanceof Reservation ? $owner : null,
                order: $owner instanceof Order ? $owner : null,
            );
        }
        ActivityLog::record('status', $payment, "Pembayaran {$name}: ".Payment::STATUSES[$payment->status]);

        return back()->with('success', 'Pembayaran disimpan.');
    }
}
