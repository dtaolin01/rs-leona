<?php

namespace App\Http\Controllers\Admin;

use App\Models\Notification;

class NotificationController extends CrudController
{
    protected string $model = Notification::class;

    protected string $route = 'notifikasi';

    protected string $title = 'Notifikasi';

    protected array $search = ['message', 'patient.full_name'];

    protected array $with = ['patient'];

    protected bool $canCreate = false;

    protected bool $canEdit = false;

    protected bool $canDelete = false;

    protected function columns(): array
    {
        return [
            'Waktu' => fn ($r) => tanggal($r->sent_at, 'D MMM YYYY, HH.mm'),
            'Pasien' => fn ($r) => $r->patient->full_name,
            'Jenis' => fn ($r) => Notification::TYPES[$r->type],
            'Saluran' => fn ($r) => $r->channel === 'whatsapp' ? 'WhatsApp' : 'Web',
            'Pesan' => fn ($r) => $r->message,
            'Hasil' => fn ($r) => $this->yesNo($r->status === 'terkirim', 'Terkirim', 'Gagal'),
        ];
    }

    protected function filters(): array
    {
        return ['type' => ['Semua jenis', Notification::TYPES]];
    }
}
