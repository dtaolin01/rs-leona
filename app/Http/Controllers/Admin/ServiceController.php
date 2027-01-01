<?php

namespace App\Http\Controllers\Admin;

use App\Models\Service;
use App\Models\Specialist;
use Illuminate\Database\Eloquent\Model;

class ServiceController extends CrudController
{
    protected string $model = Service::class;

    protected string $route = 'layanan';

    protected string $title = 'Layanan';

    protected array $search = ['name'];

    protected array $with = ['specialist'];

    protected function columns(): array
    {
        return [
            'Nama' => fn ($r) => $r->name,
            'Kelompok' => fn ($r) => Service::CATEGORIES[$r->category],
            'Harga mulai' => fn ($r) => $r->price === null ? 'Tidak dipublikasi' : rupiah($r->price),
            'Status' => fn ($r) => $this->yesNo($r->is_active, 'Tampil', 'Disembunyikan'),
        ];
    }

    protected function fields(?Model $record): array
    {
        return [
            'name' => $this->field('Nama layanan', 'text', ['required', 'max:150']),
            'category' => $this->field('Kelompok', 'select', ['required', 'in:'.implode(',', array_keys(Service::CATEGORIES))], ['options' => Service::CATEGORIES, 'help' => 'Hanya Penunjang medis dan Medical check-up berharga yang bisa diorder.']),
            'specialist_id' => $this->field('Spesialis terkait', 'select', ['nullable', 'exists:'.Specialist::class.',id'], ['options' => Specialist::orderBy('name')->pluck('name', 'id')->all()]),
            'description' => $this->field('Penjelasan', 'textarea', ['required', 'max:3000']),
            'price' => $this->field('Harga mulai (Rp)', 'number', ['nullable', 'numeric', 'between:0,999999999'], ['help' => 'Kosongkan bila harga tidak dipublikasi.']),
            'image' => $this->imageField('Gambar'),
            'is_active' => $this->activeField('Tampilkan di web'),
        ];
    }

    protected function details(Model $record): array
    {
        return parent::details($record) + ['Spesialis' => $record->specialist?->name ?? '–', 'Penjelasan' => $record->description];
    }

    protected function filters(): array
    {
        return ['category' => ['Semua kelompok', Service::CATEGORIES]];
    }
}
