<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Patient\AuthController;
use App\Models\FamilyMember;
use App\Models\Order;
use App\Models\Patient;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Model;

class PatientController extends CrudController
{
    protected string $model = Patient::class;

    protected string $route = 'pasien';

    protected string $title = 'Pasien';

    protected array $search = ['full_name', 'phone', 'nik'];

    // Pasien tidak dihapus, hanya dinonaktifkan, supaya riwayatnya tetap ada.
    protected bool $canDelete = false;

    protected function columns(): array
    {
        return [
            'Nama' => fn ($r) => $r->full_name,
            'No. HP' => fn ($r) => $r->phone,
            'NIK' => fn ($r) => $r->maskedNik(),
            'Terdaftar' => fn ($r) => tanggal($r->created_at, 'D MMM YYYY'),
            'Status' => fn ($r) => $this->yesNo($r->is_active),
        ];
    }

    protected function fields(?Model $record): array
    {
        $rules = AuthController::rules($record?->id);

        return [
            'full_name' => $this->field('Nama lengkap', 'text', $rules['full_name']),
            'phone' => $this->field('No. HP / WhatsApp', 'text', $rules['phone'], ['help' => 'Diawali 0, dipakai pasien untuk masuk.']),
            'nik' => $this->field('NIK', 'text', $rules['nik']),
            'address' => $this->field('Alamat', 'textarea', $rules['address']),
            'is_active' => $this->activeField('Akun aktif'),
        ];
    }

    protected function details(Model $record): array
    {
        $list = fn ($items) => $items->isEmpty() ? '–' : $items->implode("\n");

        return array_merge(parent::details($record), [
            'NIK' => $record->nik,
            'Alamat' => $record->address,
            'Anggota keluarga' => $list($record->familyMembers->map(fn ($m) => $m->full_name.' ('.FamilyMember::RELATIONSHIPS[$m->relationship].')')),
            'Janji temu terakhir' => $list($record->reservations()->with('schedule.doctor')->latest('id')->take(5)->get()->map(fn ($r) => "{$r->queue_number}, {$r->schedule->doctor->name}, ".tanggal($r->reservation_date, 'D MMM YYYY').' ('.Reservation::STATUSES[$r->status].')')),
            'Order terakhir' => $list($record->orders()->with('service')->latest('id')->take(5)->get()->map(fn ($o) => "{$o->order_code}, {$o->service->name} (".Order::STATUSES[$o->status].')')),
        ]);
    }

    protected function filters(): array
    {
        return ['is_active' => ['Semua status', ['1' => 'Aktif', '0' => 'Nonaktif']]];
    }
}
