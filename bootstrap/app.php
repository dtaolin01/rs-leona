<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['patient.active' => \App\Http\Middleware\EnsurePatientActive::class]);
        $middleware->web(append: [\App\Http\Middleware\SiteHeaders::class]);
        $middleware->redirectGuestsTo(fn (Request $request) => route($request->is('admin*') ? 'admin.login' : 'masuk'));
        $middleware->redirectUsersTo(fn (Request $request) => route($request->is('admin*') ? 'admin.dashboard' : 'akun.profil'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
