<?php

namespace App\Providers;

use App\Models\HospitalSetting;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
        Paginator::defaultView('partials.pagination');
        HospitalSetting::saved(fn () => HospitalSetting::forgetCache());
    }
}
