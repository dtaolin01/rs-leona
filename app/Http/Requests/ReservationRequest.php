<?php

namespace App\Http\Requests;

use App\Models\Patient;
use App\Models\Doctor;
use App\Models\FamilyMember;
use App\Models\InsurancePartner;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Dipakai pasien (Buat Janji) dan admin (reservasi untuk pasien). */
class ReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Rekanan BPJS hanya satu, jadi tidak perlu dipilih pengguna.
        if ($this->input('guarantor') === 'bpjs') {
            $this->merge(['insurance_partner_id' => InsurancePartner::where('type', 'bpjs')->where('is_active', true)->value('id')]);
        }
        if ($this->filled('policy_number')) {
            $this->merge(['policy_number' => str_replace([' ', '-'], '', $this->input('policy_number'))]);
        }
    }

    public function rules(): array
    {
        $forAdmin = $this->routeIs('admin.*');
        $patientId = $forAdmin ? $this->input('patient_id') : $this->user('patient')->id;
        $types = $this->input('guarantor') === 'bpjs' ? ['bpjs'] : ['asuransi_swasta', 'perusahaan'];

        return [
            'patient_id' => [Rule::requiredIf($forAdmin), 'nullable', 'exists:'.Patient::class.',id'],
            'doctor_id' => ['required', Rule::exists(Doctor::class, 'id')->where('is_active', true)],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before:'.today()->addDays(config('leona.booking_days'))->toDateString()],
            'time' => ['required', 'date_format:H:i'],
            'family_member_id' => ['nullable', Rule::exists(FamilyMember::class, 'id')->where('patient_id', $patientId)],
            'complaint' => ['nullable', 'string', 'max:500'],
            'guarantor' => ['required', 'in:umum,bpjs,asuransi'],
            'insurance_partner_id' => ['required_if:guarantor,bpjs,asuransi', 'nullable', Rule::when($this->input('guarantor') !== 'umum', Rule::exists(InsurancePartner::class, 'id')->where('is_active', true)->whereIn('type', $types))],
            'policy_number' => ['required_if:guarantor,bpjs,asuransi', 'nullable', Rule::when($this->input('guarantor') === 'bpjs', 'digits:13', 'alpha_num|max:30')],
        ];
    }

    public function messages(): array
    {
        return [
            'policy_number.required_if' => 'Isi nomor kartu BPJS atau nomor polis.',
            'policy_number.digits' => 'Nomor kartu BPJS harus 13 digit.',
            'insurance_partner_id.required_if' => 'Pilih rekanan asuransi.',
        ];
    }
}
