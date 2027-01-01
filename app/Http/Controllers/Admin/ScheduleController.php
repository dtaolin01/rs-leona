<?php

namespace App\Http\Controllers\Admin;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use Illuminate\Database\Eloquent\Model;

class ScheduleController extends CrudController
{
    protected string $model = DoctorSchedule::class;

    protected string $route = 'jadwal';

    protected string $title = 'Jadwal dokter';

    protected array $search = ['day', 'doctor.name'];

    protected array $with = ['doctor'];

    protected function columns(): array
    {
        return [
            'Dokter' => fn ($r) => $r->doctor->name,
            'Hari' => fn ($r) => ucfirst($r->day),
            'Jam' => fn ($r) => $r->hours(),
            'Durasi slot' => fn ($r) => $r->slot_minutes.' menit',
            'Kuota' => fn ($r) => $r->quota.' pasien',
            'Status' => fn ($r) => $this->yesNo($r->is_active),
        ];
    }

    protected function fields(?Model $record): array
    {
        return [
            'doctor_id' => $this->field('Dokter', 'select', ['required', 'exists:'.Doctor::class.',id'], ['options' => Doctor::orderBy('name')->pluck('name', 'id')->all()]),
            'day' => $this->field('Hari praktik', 'select', ['required', 'in:'.implode(',', DoctorSchedule::DAYS)], ['options' => array_combine(DoctorSchedule::DAYS, array_map('ucfirst', DoctorSchedule::DAYS))]),
            'start_time' => $this->field('Jam mulai', 'time', ['required', 'date_format:H:i']),
            'end_time' => $this->field('Jam selesai', 'time', ['required', 'date_format:H:i', 'after:start_time']),
            'slot_minutes' => $this->field('Durasi per slot (menit)', 'number', ['required', 'integer', 'between:5,240'], ['default' => 30]),
            'quota' => $this->field('Kuota pasien per sesi', 'number', ['required', 'integer', 'between:1,200'], ['default' => 8]),
            'is_active' => $this->activeField('Jadwal berlaku'),
        ];
    }

    protected function name(Model $record): string
    {
        return $record->doctor->name.', '.ucfirst($record->day).' '.$record->hours();
    }

    protected function filters(): array
    {
        return ['doctor_id' => ['Semua dokter', Doctor::orderBy('name')->pluck('name', 'id')->all()]];
    }
}
