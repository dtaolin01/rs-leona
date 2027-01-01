<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Order;
use App\Models\Patient;
use App\Models\Reservation;

/** Setiap notifikasi dicatat di tabel notifications, apa pun saluran kirimnya. */
class NotificationService
{
    public function __construct(private WhatsAppService $whatsApp) {}

    /**
     * @param  string|null  $logged  Teks yang disimpan bila berbeda dari yang dikirim (kode OTP tidak ikut disimpan).
     */
    public function send(Patient $patient, string $type, string $message, ?Reservation $reservation = null, ?Order $order = null, ?string $logged = null): Notification
    {
        $viaWhatsApp = $this->whatsApp->isConfigured();
        $sent = $viaWhatsApp ? $this->whatsApp->send($patient->phone, $message) : true;

        return Notification::create([
            'patient_id' => $patient->id,
            'reservation_id' => $reservation?->id,
            'order_id' => $order?->id,
            'channel' => $viaWhatsApp ? 'whatsapp' : 'web',
            'type' => $type,
            'message' => $logged ?? $message,
            'status' => $sent ? 'terkirim' : 'gagal',
            'sent_at' => now(),
        ]);
    }

    public function reservationCreated(Reservation $r): void
    {
        $this->send($r->patient, 'konfirmasi', "Janji temu {$r->visitorName()} dengan {$r->schedule->doctor->name} pada ".tanggal($r->reservation_date, locale: 'id').", {$r->timeLabel()} sudah tercatat. Nomor antrean: {$r->queue_number}. Harap datang 30 menit lebih awal.", reservation: $r);
    }

    public function reservationStatus(Reservation $r): void
    {
        $cancelled = $r->status === 'dibatalkan';
        $label = strtolower(Reservation::STATUSES[$r->status]);
        $this->send($r->patient, $cancelled ? 'pembatalan' : 'konfirmasi', "Janji temu {$r->queue_number} dengan {$r->schedule->doctor->name} pada ".tanggal($r->reservation_date, locale: 'id')." kini berstatus {$label}.", reservation: $r);
    }

    public function reminder(Reservation $r): void
    {
        $this->send($r->patient, 'pengingat_h1', "Pengingat: besok {$r->visitorName()} ada janji temu dengan {$r->schedule->doctor->name} pukul {$r->timeLabel()}. Nomor antrean: {$r->queue_number}.", reservation: $r);
    }

    public function orderStatus(Order $o): void
    {
        $label = strtolower(Order::STATUSES[$o->status]);
        $this->send($o->patient, $o->status === 'dibatalkan' ? 'pembatalan' : 'konfirmasi', "Order {$o->order_code} ({$o->service->name}) kini berstatus {$label}.", order: $o);
    }
}
