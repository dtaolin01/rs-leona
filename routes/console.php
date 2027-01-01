<?php

use App\Models\Reservation;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('leona:pengingat', function (NotificationService $notifications) {
    $reservations = Reservation::with('patient', 'familyMember', 'schedule.doctor')
        ->whereDate('reservation_date', today()->addDay())
        ->whereIn('status', ['menunggu', 'dikonfirmasi'])
        ->whereDoesntHave('notifications', fn ($q) => $q->where('type', 'pengingat_h1')->where('status', 'terkirim'))
        ->get();
    $reservations->each(fn ($r) => $notifications->reminder($r));
    $this->info("{$reservations->count()} pengingat dikirim.");
})->purpose('Mengirim pengingat H-1 untuk janji temu besok');

Schedule::command('leona:pengingat')->dailyAt('08:00');
