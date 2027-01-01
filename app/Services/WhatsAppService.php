<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Mengirim pesan WhatsApp lewat Fonnte. Tanpa token, pesan hanya tampil di web. */
class WhatsAppService
{
    public function isConfigured(): bool
    {
        return filled(config('leona.fonnte_token'));
    }

    public function send(string $phone, string $message): bool
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders(['Authorization' => config('leona.fonnte_token')])
                ->asForm()
                ->post('https://api.fonnte.com/send', ['target' => $phone, 'message' => $message]);

            return $response->successful() && $response->json('status') === true;
        } catch (Throwable $e) {
            Log::warning('WhatsApp gagal terkirim: '.$e->getMessage());

            return false;
        }
    }
}
