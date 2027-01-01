<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Patient;
use App\Models\Service;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    /** Membuat order beserta catatan pembayarannya (belum bayar, dilunasi di kasir). */
    public function create(Patient $patient, Service $service, array $data): Order
    {
        return DB::transaction(function () use ($patient, $service, $data) {
            do {
                $code = 'ORD-'.now()->format('ymd').'-'.Str::upper(Str::random(4));
            } while (Order::where('order_code', $code)->exists());

            $order = Order::create([
                'order_code' => $code,
                'patient_id' => $patient->id,
                'service_id' => $service->id,
                'scheduled_date' => $data['scheduled_date'],
                'quantity' => $data['quantity'],
                'total_price' => $service->price * $data['quantity'],
                'notes' => $data['notes'] ?? null,
                'status' => 'menunggu',
            ]);
            $order->payment()->create(['amount' => $order->total_price, 'status' => 'belum_bayar']);

            return $order;
        });
    }

    public function cancel(Order $order): bool
    {
        if (! $order->canBeCancelled()) {
            return false;
        }
        $order->update(['status' => 'dibatalkan']);
        $order->payment()->where('status', 'belum_bayar')->update(['status' => 'dibatalkan']);

        return true;
    }
}
