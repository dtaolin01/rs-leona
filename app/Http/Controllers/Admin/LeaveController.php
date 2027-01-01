<?php

namespace App\Http\Controllers\Admin;

use App\Models\Doctor;
use App\Models\DoctorLeave;
use Illuminate\Database\Eloquent\Model;

class LeaveController extends CrudController
{
    protected string $model = DoctorLeave::class;

    protected string $route = 'cuti';

    protected string $title = 'Cuti dokter';

    protected array $search = ['reason', 'doctor.name'];

    protected array $with = ['doctor'];

    protected function columns(): array
    {
        return [
            'Dokter' => fn ($r) => $r->doctor->name,
            'Mulai' => fn ($r) => tanggal($r->start_date, 'D MMM YYYY'),
            'Selesai' => fn ($r) => tanggal($r->end_date, 'D MMM YYYY'),
            'Alasan' => fn ($r) => $r->reason ?: '–',
        ];
    }

    protected function fields(?Model $record): array
    {
        return [
            'doctor_id' => $this->field('Dokter', 'select', ['required', 'exists:'.Doctor::class.',id'], ['options' => Doctor::orderBy('name')->pluck('name', 'id')->all()]),
            'start_date' => $this->field('Mulai cuti', 'date', ['required', 'date']),
            'end_date' => $this->field('Selesai cuti', 'date', ['required', 'date', 'after_or_equal:start_date']),
            'reason' => $this->field('Alasan', 'text', ['nullable', 'max:255'], ['help' => 'Slot di tanggal cuti otomatis tidak bisa dipilih. Janji temu yang sudah ada perlu dibatalkan manual.']),
        ];
    }

    protected function name(Model $record): string
    {
        return 'Cuti '.$record->doctor->name;
    }
}
