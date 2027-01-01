<?php

return [
    'defaults' => ['guard' => 'patient', 'passwords' => null],

    // Dua pintu masuk terpisah: pasien (OTP) dan admin (email + password).
    'guards' => [
        'patient' => ['driver' => 'session', 'provider' => 'patients'],
        'admin' => ['driver' => 'session', 'provider' => 'admins'],
    ],

    'providers' => [
        'patients' => ['driver' => 'eloquent', 'model' => App\Models\Patient::class],
        'admins' => ['driver' => 'eloquent', 'model' => App\Models\Admin::class],
    ],

    'passwords' => [],
    'password_timeout' => 10800,
];
