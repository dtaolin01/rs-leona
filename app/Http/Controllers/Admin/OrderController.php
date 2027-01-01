<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Services\NotificationService;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public const NEXT = ['menunggu' => ['diproses', 'dibatalkan'], 'diproses' => ['selesai', 'dibatalkan'], 'selesai' => [], 'dibatalkan' => []];

    public function index(Request $request)
    {
        $orders = Order::with('patient', 'service', 'payment')
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->query('bayar'), fn ($q, $status) => $q->whereRelation('payment', 'status', $status))
            ->when($request->query('tanggal'), fn ($q, $date) => $q->whereDate('scheduled_date', $date))
            ->when($request->query('cari'), fn ($q, $term) => $q->where(fn ($q) => $q
                ->where('order_code', 'like', "%{$term}%")
                ->orWhereRelation('patient', 'full_name', 'like', "%{$term}%")
                ->orWhereRelation('service', 'name', 'like', "%{$term}%")))
            ->latest('id')->paginate(15)->withQueryString();

        return view('admin.orders.index', ['orders' => $orders]);
    }

    public function show(int $id)
    {
        $order = Order::with('patient', 'service', 'payment.admin', 'notifications')->findOrFail($id);

        return view('admin.orders.show', ['order' => $order, 'next' => self::NEXT[$order->status]]);
    }

    public function status(Request $request, int $id, OrderService $orders, NotificationService $notifications)
    {
        $order = Order::findOrFail($id);
        $data = $request->validate(['status' => ['required', 'in:'.implode(',', array_keys(Order::STATUSES))]]);
        if (! in_array($data['status'], self::NEXT[$order->status])) {
            return back()->with('error', 'Status tidak bisa diubah ke pilihan itu.');
        }

        $data['status'] === 'dibatalkan' ? $orders->cancel($order) : $order->update($data);
        $notifications->orderStatus($order);
        ActivityLog::record('status', $order, "Status order {$order->order_code} menjadi {$order->status}");

        return back()->with('success', 'Status order diperbarui.');
    }
}
