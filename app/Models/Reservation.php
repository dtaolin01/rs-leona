<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reservation extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = [
        'reservation_date' => 'date',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function familyMember(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(DoctorSchedule::class, 'doctor_schedule_id');
    }

    public function insurancePartner(): BelongsTo
    {
        return $this->belongsTo(InsurancePartner::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public const STATUSES = ['menunggu' => 'Menunggu', 'dikonfirmasi' => 'Dikonfirmasi', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];

    public const GUARANTORS = ['umum' => 'Umum / pribadi', 'bpjs' => 'BPJS Kesehatan', 'asuransi' => 'Asuransi lain'];

    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['menunggu', 'dikonfirmasi']);
    }

    public function visitorName(): string
    {
        return $this->familyMember?->full_name ?? $this->patient->full_name;
    }

    public function timeLabel(): string
    {
        return str_replace(':', '.', substr($this->reservation_time, 0, 5)).' '.config('leona.timezone_label');
    }
}
