<?php

namespace App\Services;

use App\Models\Patient;
use Illuminate\Support\Facades\RateLimiter;

class OtpService
{
    private const MAX_ATTEMPTS = 5;

    public function __construct(private NotificationService $notifications) {}

    /** Mengirim kode baru. Mengembalikan sisa detik tunggu bila kode baru saja dikirim, atau 0 bila terkirim. */
    public function send(Patient $patient): int
    {
        $key = "otp-send:{$patient->id}";
        if (RateLimiter::tooManyAttempts($key, 1)) {
            return RateLimiter::availableIn($key);
        }
        RateLimiter::hit($key, 60);
        RateLimiter::clear("otp-try:{$patient->id}");

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $minutes = config('leona.otp_minutes');
        $patient->update(['otp_code' => $code, 'otp_expires_at' => now()->addMinutes($minutes)]);

        $this->notifications->send(
            $patient, 'otp',
            "Kode OTP RS Leona: {$code}. Berlaku {$minutes} menit. Jangan berikan kode ini kepada siapa pun.",
            logged: 'Kode OTP untuk masuk sudah dibuat.'
        );

        return 0;
    }

    /** Mengembalikan null bila kode benar, atau pesan kesalahan. */
    public function verify(Patient $patient, string $code): ?string
    {
        $key = "otp-try:{$patient->id}";
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return 'Terlalu banyak percobaan. Kirim ulang kode untuk mencoba lagi.';
        }
        if (! $patient->otp_code || $patient->otp_expires_at?->isPast()) {
            return 'Kode sudah tidak berlaku. Kirim ulang kode baru.';
        }
        if (! hash_equals($patient->otp_code, $code)) {
            RateLimiter::hit($key, 600);

            return 'Kode salah. Periksa lagi 6 digit yang Anda terima.';
        }

        RateLimiter::clear($key);
        RateLimiter::clear("otp-send:{$patient->id}");
        $patient->update(['otp_code' => null, 'otp_expires_at' => null]);

        return null;
    }
}
