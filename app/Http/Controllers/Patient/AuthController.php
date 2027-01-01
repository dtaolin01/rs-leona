<?php

namespace App\Http\Controllers\Patient;

use App\Models\FamilyMember;
use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Services\OtpService;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private OtpService $otp) {}

    public function login()
    {
        return view('patient.auth', ['tab' => 'masuk']);
    }

    public function registerForm()
    {
        return view('patient.auth', ['tab' => 'daftar']);
    }

    public function register(Request $request)
    {
        $request->merge(['phone' => Patient::normalizePhone($request->input('phone'))]);
        $data = $request->validate(self::rules() + ['terms' => ['accepted']]);
        unset($data['terms']);

        return $this->startOtp($request, Patient::create($data)->fresh());
    }

    public function sendOtp(Request $request)
    {
        $request->merge(['phone' => Patient::normalizePhone($request->input('phone'))]);
        $request->validate(['phone' => ['required', 'digits_between:9,15']]);

        $patient = Patient::where('phone', $request->phone)->first();
        if (! $patient) {
            return back()->withInput()->withErrors(['phone' => 'Nomor ini belum terdaftar. Buat akun baru lewat tab Daftar.']);
        }
        if (! $patient->is_active) {
            return back()->withInput()->withErrors(['phone' => 'Akun ini dinonaktifkan. Hubungi call center '.setting('call_center').'.']);
        }

        return $this->startOtp($request, $patient);
    }

    public function otpForm(Request $request)
    {
        $patient = $this->pendingPatient($request);
        if (! $patient) {
            return redirect()->route('masuk');
        }

        return view('patient.otp', [
            'patient' => $patient,
            'demoCode' => config('leona.otp_demo') ? $patient->otp_code : null,
        ]);
    }

    public function resend(Request $request)
    {
        $patient = $this->pendingPatient($request);

        return $patient ? $this->startOtp($request, $patient) : redirect()->route('masuk');
    }

    public function verify(Request $request)
    {
        $patient = $this->pendingPatient($request);
        if (! $patient) {
            return redirect()->route('masuk');
        }
        $data = $request->validate(['code' => ['required', 'digits:6']]);

        if ($error = $this->otp->verify($patient, $data['code'])) {
            return back()->withErrors(['code' => $error]);
        }

        auth('patient')->login($patient);
        $request->session()->regenerate();
        $request->session()->forget('otp_patient_id');

        return redirect()->intended(route('janji'))->with('success', __('Selamat datang, :name.', ['name' => $patient->firstName()]));
    }

    public function logout(Request $request)
    {
        auth('patient')->logout();
        $request->session()->forget('leona_session');
        $request->session()->regenerate();

        return redirect()->route('home')->with('success', 'Anda sudah keluar.');
    }

    /** Aturan data diri, dipakai juga oleh profil pasien dan panel admin. */
    public static function rules(?int $ignoreId = null): array
    {
        return [
            'full_name' => ['required', 'string', 'min:3', 'max:150'],
            'phone' => ['required', 'digits_between:9,15', 'starts_with:0', "unique:".Patient::class.",phone,{$ignoreId}"],
            'address' => ['required', 'string', 'min:5', 'max:500'],
            'nik' => ['required', 'digits:16', "unique:".Patient::class.",nik,{$ignoreId}", 'unique:'.FamilyMember::class.',nik'],
        ];
    }

    private function startOtp(Request $request, Patient $patient)
    {
        $request->session()->put('otp_patient_id', $patient->id);
        $wait = $this->otp->send($patient);

        return $wait
            ? redirect()->route('otp')->with('info', "Kode sudah dikirim. Tunggu {$wait} detik untuk mengirim ulang.")
            : redirect()->route('otp');
    }

    private function pendingPatient(Request $request): ?Patient
    {
        return Patient::where('is_active', true)->find($request->session()->get('otp_patient_id'));
    }
}
