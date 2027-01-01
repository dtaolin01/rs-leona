<?php

namespace App\Http\Controllers\Admin;

use App\Models\Doctor;
use App\Models\Specialist;
use Illuminate\Database\Eloquent\Model;

class DoctorController extends CrudController
{
    protected string $model = Doctor::class;

    protected string $route = 'dokter';

    protected string $title = 'Dokter';

    protected array $search = ['name', 'sip_number', 'specialist.name'];

    protected array $with = ['specialist', 'schedules'];

    protected function columns(): array
    {
        return [
            'Nama' => fn ($r) => $r->name,
            'Spesialis' => fn ($r) => $r->specialist->name,
            'Jadwal' => fn ($r) => $r->scheduleSummary(),
            'Status' => fn ($r) => $this->yesNo($r->is_active),
        ];
    }

    protected function fields(?Model $record): array
    {
        return [
            'name' => $this->field('Nama lengkap dengan gelar', 'text', ['required', 'max:150']),
            'specialist_id' => $this->field('Spesialis', 'select', ['required', 'exists:'.Specialist::class.',id'], ['options' => Specialist::orderBy('name')->pluck('name', 'id')->all()]),
            'sip_number' => $this->field('Nomor SIP', 'text', ['required', 'max:50']),
            'gender' => $this->field('Jenis kelamin', 'select', ['nullable', 'in:L,P'], ['options' => ['L' => 'Laki-laki', 'P' => 'Perempuan']]),
            'photo' => $this->imageField('Foto'),
            'bio' => $this->field('Profil singkat', 'textarea', ['nullable', 'max:2000']),
            'is_active' => $this->activeField('Masih praktik'),
        ];
    }

    protected function details(Model $record): array
    {
        return parent::details($record) + [
            'Nomor SIP' => $record->sip_number,
            'Jenis kelamin' => ['L' => 'Laki-laki', 'P' => 'Perempuan'][$record->gender] ?? 'Belum diisi',
            'Profil' => $record->bio,
        ];
    }

    protected function filters(): array
    {
        return ['specialist_id' => ['Semua spesialis', Specialist::orderBy('name')->pluck('name', 'id')->all()]];
    }
}
