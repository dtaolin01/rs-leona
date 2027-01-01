<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Pasien yang dinonaktifkan admin langsung keluar, walaupun sesinya masih berjalan. */
class EnsurePatientActive
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user('patient')->is_active) {
            auth('patient')->logout();

            return redirect()->route('masuk')->withErrors(['phone' => 'Akun Anda dinonaktifkan. Hubungi call center '.setting('call_center').'.']);
        }

        return $next($request);
    }
}
