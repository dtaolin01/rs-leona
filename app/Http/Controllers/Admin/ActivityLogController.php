<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;

class ActivityLogController extends CrudController
{
    protected string $model = ActivityLog::class;

    protected string $route = 'log';

    protected string $title = 'Log aktivitas';

    protected array $search = ['table_name', 'description'];

    protected array $with = ['admin'];

    protected bool $canCreate = false;

    protected bool $canEdit = false;

    protected bool $canDelete = false;

    protected function columns(): array
    {
        return [
            'Waktu' => fn ($r) => tanggal($r->created_at, 'D MMM YYYY, HH.mm'),
            'Admin' => fn ($r) => $r->admin->name,
            'Aksi' => fn ($r) => ActivityLog::ACTIONS[$r->action],
            'Tabel' => fn ($r) => $r->table_name,
            'ID data' => fn ($r) => $r->record_id,
            'Keterangan' => fn ($r) => $r->description ?: '–',
        ];
    }

    protected function filters(): array
    {
        return ['action' => ['Semua aksi', ActivityLog::ACTIONS]];
    }
}
