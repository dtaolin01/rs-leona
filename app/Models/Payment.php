<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = [
        'paid_at' => 'datetime',
        'amount' => 'decimal:2',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public const STATUSES = ['belum_bayar' => 'Belum bayar', 'lunas' => 'Lunas', 'dibatalkan' => 'Dibatalkan'];

    public const METHODS = ['tunai' => 'Tunai', 'transfer' => 'Transfer', 'debit_kredit' => 'Debit / kredit', 'bpjs' => 'BPJS', 'asuransi' => 'Asuransi'];
}
