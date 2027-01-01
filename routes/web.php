<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LeonaChatController;
use App\Http\Controllers\Patient;
use App\Http\Controllers\PublicController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/* ---------- Halaman publik ---------- */
Route::get('/', HomeController::class)->name('home');
Route::controller(PublicController::class)->group(function () {
    Route::get('/layanan', 'services')->name('layanan');
    Route::get('/layanan/{service}', 'service')->name('layanan.show')->whereNumber('service');
    Route::get('/spesialis', 'specialists')->name('spesialis');
    Route::get('/spesialis/{specialist}', 'specialist')->name('spesialis.show')->whereNumber('specialist');
    Route::get('/dokter', 'doctors')->name('dokter');
    Route::get('/jadwal', 'timetable')->name('jadwal');
    Route::get('/dokter/{doctor}', 'doctor')->name('dokter.show')->whereNumber('doctor');
    Route::get('/dokter/{doctor}/tanggal', 'dates')->name('dokter.dates')->whereNumber('doctor');
    Route::get('/dokter/{doctor}/slot', 'slots')->name('dokter.slots')->whereNumber('doctor');
    Route::get('/kamar', 'rooms')->name('kamar');
    Route::get('/artikel', 'articles')->name('artikel');
    Route::get('/artikel/{slug}', 'article')->name('artikel.show');
    Route::get('/testimoni', 'testimonials')->name('testimoni');
    Route::get('/testimoni/{testimonial}', 'testimonial')->name('testimoni.show')->whereNumber('testimonial');
    Route::get('/kontak', 'contact')->name('kontak');
});
Route::get('/bahasa/{locale}', function (Request $request, string $locale) {
    $request->session()->put('locale', $locale);

    return back();
})->whereIn('locale', ['id', 'en'])->name('bahasa');
Route::view('/tentang', 'public.about')->name('tentang');
Route::view('/ketentuan', 'public.terms')->name('ketentuan');
Route::post('/leona/chat', LeonaChatController::class)->middleware('throttle:120,1,chat')->name('leona.chat');

/* Batas permintaan dihitung per alamat IP dan per jenis (chat, masuk, dst.), cukup longgar untuk satu kelas
   yang memakai WiFi sama. Salah kode OTP dibatasi lebih ketat per pasien di OtpService. */

/* ---------- Masuk / daftar pasien (OTP) ---------- */
Route::controller(Patient\AuthController::class)->group(function () {
    Route::middleware('guest:patient')->group(function () {
        Route::get('/masuk', 'login')->name('masuk');
        Route::post('/masuk', 'sendOtp')->middleware('throttle:60,1,masuk');
        Route::get('/daftar', 'registerForm')->name('daftar');
        Route::post('/daftar', 'register')->middleware('throttle:60,1,daftar');
        Route::get('/otp', 'otpForm')->name('otp');
        Route::post('/otp', 'verify')->middleware('throttle:120,1,otp');
        Route::post('/otp/kirim-ulang', 'resend')->name('otp.resend')->middleware('throttle:60,1,resend');
    });
    Route::post('/keluar', 'logout')->name('keluar');
});

/* ---------- Akun pasien ---------- */
Route::middleware(['auth:patient', 'patient.active'])->group(function () {
    Route::get('/janji', [Patient\ReservationController::class, 'create'])->name('janji');
    Route::post('/janji', [Patient\ReservationController::class, 'store'])->middleware('throttle:10,1,janji');
    Route::get('/layanan/{service}/order', [Patient\OrderController::class, 'create'])->name('order.create')->whereNumber('service');
    Route::post('/layanan/{service}/order', [Patient\OrderController::class, 'store'])->middleware('throttle:10,1,order')->whereNumber('service');

    Route::prefix('akun')->name('akun.')->group(function () {
        Route::get('/', [Patient\ProfileController::class, 'edit'])->name('profil');
        Route::put('/', [Patient\ProfileController::class, 'update']);
        Route::get('/notifikasi', [Patient\ProfileController::class, 'notifications'])->name('notifikasi');

        Route::get('/reservasi', [Patient\ReservationController::class, 'index'])->name('reservasi.index');
        Route::get('/reservasi/{id}', [Patient\ReservationController::class, 'show'])->name('reservasi.show')->whereNumber('id');
        Route::get('/reservasi/{id}/kalender', [Patient\ReservationController::class, 'calendar'])->name('reservasi.calendar')->whereNumber('id');
        Route::get('/reservasi/{id}/jadwal', [Patient\ReservationController::class, 'editSchedule'])->name('reservasi.reschedule')->whereNumber('id');
        Route::post('/reservasi/{id}/jadwal', [Patient\ReservationController::class, 'reschedule'])->whereNumber('id');
        Route::post('/reservasi/{id}/batal', [Patient\ReservationController::class, 'cancel'])->name('reservasi.cancel')->whereNumber('id');

        Route::get('/order', [Patient\OrderController::class, 'index'])->name('order.index');
        Route::get('/order/{id}', [Patient\OrderController::class, 'show'])->name('order.show')->whereNumber('id');
        Route::post('/order/{id}/batal', [Patient\OrderController::class, 'cancel'])->name('order.cancel')->whereNumber('id');

        Route::resource('testimoni', Patient\TestimonialController::class)->except('show')->parameters(['testimoni' => 'id'])->whereNumber('id');
        Route::resource('keluarga', Patient\FamilyController::class)->except('show')->parameters(['keluarga' => 'id'])->whereNumber('id');
    });
});

/* ---------- Panel admin ---------- */
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('/masuk', [Admin\AuthController::class, 'login'])->name('login');
        Route::post('/masuk', [Admin\AuthController::class, 'store'])->middleware('throttle:10,1,admin');
    });

    Route::middleware('auth:admin')->group(function () {
        Route::post('/keluar', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        foreach ([
            'dokter' => Admin\DoctorController::class,
            'spesialis' => Admin\SpecialistController::class,
            'jadwal' => Admin\ScheduleController::class,
            'cuti' => Admin\LeaveController::class,
            'layanan' => Admin\ServiceController::class,
            'pasien' => Admin\PatientController::class,
            'keluarga' => Admin\FamilyMemberController::class,
            'testimoni' => Admin\TestimonialController::class,
            'basis-jawaban' => Admin\KnowledgeBaseController::class,
            'chat' => Admin\ChatLogController::class,
            'artikel' => Admin\ArticleController::class,
            'rekanan' => Admin\InsurancePartnerController::class,
            'kamar' => Admin\RoomClassController::class,
            'notifikasi' => Admin\NotificationController::class,
            'log' => Admin\ActivityLogController::class,
            'akun-admin' => Admin\AdminAccountController::class,
        ] as $name => $controller) {
            Route::resource($name, $controller)->parameters([$name => 'id'])->whereNumber('id');
        }

        Route::resource('reservasi', Admin\ReservationController::class)->only('index', 'create', 'store', 'show')->parameters(['reservasi' => 'id'])->whereNumber('id');
        Route::post('/reservasi/{id}/status', [Admin\ReservationController::class, 'status'])->name('reservasi.status')->whereNumber('id');
        Route::post('/reservasi/{id}/pembayaran', [Admin\PaymentController::class, 'reservation'])->name('reservasi.payment')->whereNumber('id');

        Route::resource('order', Admin\OrderController::class)->only('index', 'show')->parameters(['order' => 'id'])->whereNumber('id');
        Route::post('/order/{id}/status', [Admin\OrderController::class, 'status'])->name('order.status')->whereNumber('id');
        Route::post('/order/{id}/pembayaran', [Admin\PaymentController::class, 'order'])->name('order.payment')->whereNumber('id');

        Route::get('/laporan', [Admin\ReportController::class, 'index'])->name('laporan');
        Route::get('/laporan/{type}.csv', [Admin\ReportController::class, 'export'])->whereIn('type', ['reservasi', 'order'])->name('laporan.export');
        Route::get('/pengaturan', [Admin\SettingController::class, 'edit'])->name('pengaturan');
        Route::put('/pengaturan', [Admin\SettingController::class, 'update']);
    });
});
