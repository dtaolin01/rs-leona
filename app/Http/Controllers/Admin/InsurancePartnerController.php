<?php

namespace App\Http\Controllers\Admin;

use App\Models\InsurancePartner;
use Illuminate\Database\Eloquent\Model;

class InsurancePartnerController extends CrudController
{
    protected string $model = InsurancePartner::class;

    protected string $route = 'rekanan';

    protected string $title = 'Rekanan asuransi';

    protected array $search = ['name'];

    protected function columns(): array
    {
        return [
            'Nama' => fn ($r) => $r->name,
            'Jenis' => fn ($r) => InsurancePartner::TYPES[$r->type],
            'Status' => fn ($r) => $this->yesNo($r->is_active, 'Bekerja sama', 'Berakhir'),
        ];
    }

    protected function fields(?Model $record): array
    {
        return [
            'name' => $this->field('Nama rekanan', 'text', ['required', 'max:150']),
            'type' => $this->field('Jenis', 'select', ['required', 'in:'.implode(',', array_keys(InsurancePartner::TYPES))], ['options' => InsurancePartner::TYPES]),
            'logo' => $this->imageField('Logo'),
            'is_active' => $this->activeField('Masih bekerja sama'),
        ];
    }
}
