<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public const TYPES = ['otp' => 'Kode OTP', 'konfirmasi' => 'Konfirmasi', 'pengingat_h1' => 'Pengingat H-1', 'pembatalan' => 'Pembatalan', 'status_bayar' => 'Status pembayaran'];
}
