<?php

namespace App\Http\Controllers\Admin;

use App\Models\Specialist;
use Illuminate\Database\Eloquent\Model;

class SpecialistController extends CrudController
{
    protected string $model = Specialist::class;

    protected string $route = 'spesialis';

    protected string $title = 'Spesialis';

    protected array $search = ['name', 'title_code'];

    protected array $with = ['doctors'];

    protected function columns(): array
    {
        return [
            'Nama' => fn ($r) => $r->name,
            'Gelar' => fn ($r) => $r->title_code,
            'Jumlah dokter' => fn ($r) => $r->doctors->count(),
            'Penjelasan' => fn ($r) => $r->description,
        ];
    }

    protected function fields(?Model $record): array
    {
        return [
            'name' => $this->field('Nama spesialis', 'text', ['required', 'max:100']),
            'title_code' => $this->field('Gelar', 'text', ['required', 'max:10'], ['help' => 'Contoh: Sp.A']),
            'description' => $this->field('Penjelasan singkat', 'textarea', ['required', 'max:2000']),
            'icon' => $this->field('Ikon', 'select', ['nullable', 'in:'.implode(',', array_keys(self::ICONS))], ['options' => self::ICONS]),
        ];
    }

    /** Nama file di resources/icons. */
    private const ICONS = [
        'stethoscope' => 'Stetoskop', 'baby' => 'Bayi', 'heart-pulse' => 'Jantung', 'venus' => 'Kandungan', 'bandage' => 'Bedah', 'brain' => 'Otak',
        'ear' => 'Telinga', 'smile' => 'Gigi & mulut', 'eye' => 'Mata', 'hand' => 'Kulit', 'bone' => 'Tulang', 'wind' => 'Paru', 'droplets' => 'Saluran kemih', 'activity' => 'Umum',
    ];
}
