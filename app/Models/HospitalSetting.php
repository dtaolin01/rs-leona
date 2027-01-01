<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HospitalSetting extends Model
{
    public const CREATED_AT = null;

    protected $guarded = ['id'];

    /** Label tiap pengaturan yang bisa diubah admin. */
    public const LABELS = [
        'hospital_name' => 'Nama rumah sakit',
        'tagline' => 'Kalimat pembuka di beranda',
        'address' => 'Alamat',
        'igd_phone' => 'Nomor telepon IGD',
        'call_center' => 'Nomor call center',
        'whatsapp' => 'Nomor WhatsApp',
        'email' => 'Email',
        'visiting_noon' => 'Jam besuk siang',
        'visiting_evening' => 'Jam besuk sore',
        'visiting_rules' => 'Aturan besuk',
        'maps_query' => 'Lokasi di Google Maps (nama tempat atau koordinat)',
    ];

    /** Pengaturan berupa gambar, diunggah lewat form yang sama. */
    public const PHOTO = 'hero_photo';

    private static ?array $cached = null;

    public static function get(string $key, string $default = ''): string
    {
        self::$cached ??= self::pluck('value', 'key')->all();

        return (string) (self::$cached[$key] ?? $default);
    }

    public static function forgetCache(): void
    {
        self::$cached = null;
    }

    /** Mengganti {igd_phone}, {address}, dst. di dalam teks jawaban Leona AI. */
    public static function fillText(string $text): string
    {
        return preg_replace_callback('/\{(\w+)\}/', fn ($m) => isset(self::LABELS[$m[1]]) ? self::get($m[1]) : $m[0], $text);
    }
}
