<?php

namespace App\Http\Controllers\Admin;

use App\Models\AiChatLog;

class ChatLogController extends CrudController
{
    protected string $model = AiChatLog::class;

    protected string $route = 'chat';

    protected string $title = 'Riwayat chat Leona AI';

    protected array $search = ['question', 'answer'];

    protected array $with = ['patient'];

    protected bool $canCreate = false;

    protected bool $canEdit = false;

    protected bool $canDelete = false;

    protected function columns(): array
    {
        return [
            'Waktu' => fn ($r) => tanggal($r->created_at, 'D MMM YYYY, HH.mm'),
            'Pengguna' => fn ($r) => $r->patient?->full_name ?? 'Pengunjung',
            'Pertanyaan' => fn ($r) => $r->question,
            'Jawaban' => fn ($r) => $r->answer,
            'Hasil' => fn ($r) => $this->yesNo($r->is_answered, 'Terjawab', 'Belum terjawab'),
        ];
    }

    protected function query(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::query()->when(request('terjawab') !== null, fn ($q) => $q->where('is_answered', request('terjawab')));
    }

    protected function filters(): array
    {
        return ['is_answered' => ['Semua hasil', ['1' => 'Terjawab', '0' => 'Belum terjawab']]];
    }
}
