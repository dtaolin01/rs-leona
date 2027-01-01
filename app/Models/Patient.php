<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Patient extends Authenticatable
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
        'otp_expires_at' => 'datetime',
    ];

    public function familyMembers(): HasMany
    {
        return $this->hasMany(FamilyMember::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function testimonials(): HasMany
    {
        return $this->hasMany(Testimonial::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    protected $hidden = ['otp_code'];

    // Pasien masuk dengan OTP, jadi tidak ada password maupun remember_token
    public function getAuthPassword()
    {
        return '';
    }

    public function getRememberTokenName()
    {
        return '';
    }

    /** 08xx, 628xx, dan +628xx dianggap nomor yang sama. */
    public static function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        return str_starts_with($digits, '62') ? '0'.substr($digits, 2) : $digits;
    }

    public function maskedNik(): string
    {
        return substr($this->nik, 0, 4).' •••• •••• '.substr($this->nik, -4);
    }

    public function firstName(): string
    {
        return strtok($this->full_name, ' ');
    }
}
