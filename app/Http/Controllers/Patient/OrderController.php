<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Services\NotificationService;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        return view('patient.orders.index', [
            'orders' => $request->user('patient')->orders()->with('service', 'payment')->latest('id')->paginate(10),
        ]);
    }

    public function create(Service $service)
    {
        abort_unless($service->canBeOrdered(), 404);

        return view('patient.orders.create', ['service' => $service]);
    }

    public function store(Request $request, Service $service, OrderService $orders, NotificationService $notifications)
    {
        abort_unless($service->canBeOrdered(), 404);
        $data = $request->validate([
            'scheduled_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before:'.today()->addMonths(3)->toDateString()],
            'quantity' => ['required', 'integer', 'between:1,10'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $order = $orders->create($request->user('patient'), $service, $data);
        $notifications->orderStatus($order);

        return redirect()->route('akun.order.show', $order->id)->with('success', 'Order berhasil dibuat. Pembayaran dilakukan di kasir.');
    }

    public function show(Request $request, int $id)
    {
        return view('patient.orders.show', ['order' => $request->user('patient')->orders()->with('service', 'payment')->findOrFail($id)]);
    }

    public function cancel(Request $request, int $id, OrderService $orders, NotificationService $notifications)
    {
        $order = $request->user('patient')->orders()->with('service')->findOrFail($id);
        if (! $orders->cancel($order)) {
            return back()->with('error', 'Order ini sudah tidak bisa dibatalkan.');
        }
        $notifications->orderStatus($order);

        return back()->with('success', 'Order dibatalkan.');
    }
}
