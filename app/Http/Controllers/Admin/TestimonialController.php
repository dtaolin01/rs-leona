<?php

namespace App\Http\Controllers\Admin;

use App\Models\Testimonial;

class TestimonialController extends CrudController
{
    protected string $model = Testimonial::class;

    protected string $route = 'testimoni';

    protected string $title = 'Testimoni';

    protected array $search = ['content', 'patient.full_name'];

    protected array $with = ['patient', 'doctor'];

    protected bool $canCreate = false;

    protected bool $canEdit = false;

    protected function columns(): array
    {
        return [
            'Pasien' => fn ($r) => $r->patient->full_name,
            'Nilai' => fn ($r) => $r->rating.' dari 5',
            'Dokter' => fn ($r) => $r->doctor?->name ?? 'Umum',
            'Isi' => fn ($r) => $r->content,
            'Ditulis' => fn ($r) => tanggal($r->created_at, 'D MMM YYYY'),
        ];
    }

    protected function filters(): array
    {
        return ['rating' => ['Semua nilai', [1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5']]];
    }
}
