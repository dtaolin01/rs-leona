<?php

return [
    'timezone_label' => env('APP_TIMEZONE_LABEL', 'WITA'),

    // true = kode OTP ditampilkan di layar (untuk demo, karena belum ada layanan WhatsApp).
    'otp_demo' => env('OTP_DEMO', false),
    'otp_minutes' => 5,

    // Tanda "prototype" di semua halaman dan larangan untuk mesin pencari.
    'prototype' => env('APP_PROTOTYPE', true),

    // Akun admin pertama, dibuat oleh seeder.
    'admin_email' => env('ADMIN_EMAIL', 'admin@rsleona.test'),
    'admin_password' => env('ADMIN_PASSWORD'),

    // Berapa hari ke depan pasien bisa memilih tanggal kunjungan.
    'booking_days' => 28,

    // Opsional: token Fonnte untuk mengirim WhatsApp sungguhan.
    'fonnte_token' => env('FONNTE_TOKEN'),

    // Opsional: tanpa kunci ini Leona menjawab dari basis jawaban (kata kunci).
    'ai_key' => env('ANTHROPIC_API_KEY'),
    'ai_model' => env('ANTHROPIC_MODEL', 'claude-haiku-5-5'),

    // Kata yang selalu diarahkan ke IGD.
    'emergency_words' => [
        'darurat', 'gawat', 'igd', 'ugd', 'kejang', 'pingsan', 'tidak sadar', 'sesak', 'susah napas', 'sulit bernapas',
        'nyeri dada', 'sakit dada', 'stroke', 'kecelakaan', 'pendarahan', 'perdarahan', 'keracunan', 'bunuh diri', 'ambulans', 'ambulan',
    ],

    // Keluhan umum => nama spesialis di tabel specialists.
    'symptoms' => [
        // Yang lebih khusus ditaruh lebih dulu.
        'Bedah Anak' => ['bedah anak', 'operasi anak'],
        'Bedah Mulut' => ['bedah mulut', 'gigi bungsu', 'geraham bungsu'],
        'Bedah Toraks & Kardiovaskular' => ['toraks', 'btkv', 'bedah jantung', 'varises'],
        'Rehabilitasi Medik' => ['rehabilitasi', 'rehab medik', 'fisioterapi', 'terapi gerak'],
        'THT' => ['tht', 'telinga', 'hidung', 'tenggorokan', 'sinus', 'amandel'],
        'Anak' => ['anak', 'bayi', 'balita', 'imunisasi', 'pediatri'],
        'Kandungan' => ['hamil', 'kehamilan', 'kandungan', 'kebidanan', 'haid', 'menstruasi', 'usg', 'persalinan', 'melahirkan'],
        'Jantung' => ['jantung', 'berdebar', 'kardiologi'],
        'Saraf' => ['saraf', 'syaraf', 'migrain', 'vertigo', 'kesemutan', 'sakit kepala'],
        'Ortopedi' => ['ortopedi', 'tulang', 'patah', 'sendi', 'lutut', 'keseleo', 'terkilir', 'nyeri punggung'],
        'Paru' => ['paru', 'asma', 'tbc', 'batuk lama', 'batuk darah'],
        'Urologi' => ['urologi', 'prostat', 'kencing', 'buang air kecil', 'saluran kemih', 'batu ginjal'],
        'Gigi' => ['gigi', 'gusi', 'mulut', 'karang gigi', 'behel'],
        'Mata' => ['mata', 'katarak', 'rabun', 'minus'],
        'Kulit & Kelamin' => ['kulit', 'kelamin', 'jerawat', 'gatal', 'eksim', 'ruam'],
        'Bedah' => ['bedah', 'operasi', 'hernia', 'benjolan', 'usus buntu'],
        'Penyakit Dalam' => ['penyakit dalam', 'internis', 'demam', 'diabetes', 'maag', 'lambung', 'darah tinggi', 'hipertensi', 'kolesterol', 'batuk'],
    ],
];
