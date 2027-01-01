<?php

use App\Models\HospitalSetting;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/** Pengaturan rumah sakit dari tabel hospital_settings. */
function setting(string $key, string $default = ''): string
{
    return HospitalSetting::get($key, $default);
}

function rupiah(float|string|null $amount): string
{
    return 'Rp'.number_format((float) $amount, 0, ',', '.');
}

/** Tanggal berbahasa Indonesia, mis. "Senin, 4 Januari 2027". */
function tanggal(CarbonInterface|string|null $date, string $format = 'dddd, D MMMM YYYY', ?string $locale = null): string
{
    return $date ? Carbon::parse($date)->locale($locale ?? app()->getLocale())->isoFormat($format) : '–';
}
