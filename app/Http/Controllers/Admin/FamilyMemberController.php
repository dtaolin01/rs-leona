<?php

namespace App\Http\Controllers\Admin;

use App\Models\FamilyMember;

class FamilyMemberController extends CrudController
{
    protected string $model = FamilyMember::class;

    protected string $route = 'keluarga';

    protected string $title = 'Anggota keluarga';

    protected array $search = ['full_name', 'nik', 'patient.full_name'];

    protected array $with = ['patient'];

    protected bool $canCreate = false;

    protected bool $canEdit = false;

    protected bool $canDelete = false;

    protected function columns(): array
    {
        return [
            'Nama' => fn ($r) => $r->full_name,
            'Pemilik akun' => fn ($r) => $r->patient->full_name,
            'Hubungan' => fn ($r) => FamilyMember::RELATIONSHIPS[$r->relationship],
            'Tanggal lahir' => fn ($r) => tanggal($r->birth_date, 'D MMM YYYY'),
            'NIK' => fn ($r) => substr($r->nik, 0, 4).' •••• •••• '.substr($r->nik, -4),
        ];
    }
}
