<?php

namespace App\Http\Controllers\Admin;

use App\Models\RoomClass;
use Illuminate\Database\Eloquent\Model;

class RoomClassController extends CrudController
{
    protected string $model = RoomClass::class;

    protected string $route = 'kamar';

    protected string $title = 'Kamar rawat inap';

    protected array $search = ['name'];

    protected array $with = ['updatedBy'];

    protected function columns(): array
    {
        return [
            'Kelas' => fn ($r) => $r->name,
            'Tarif per malam' => fn ($r) => rupiah($r->price_per_night),
            'Tersedia' => fn ($r) => "{$r->available_beds} dari {$r->total_beds}",
            'Diperbarui' => fn ($r) => tanggal($r->updated_at, 'D MMM YYYY, HH.mm').($r->updatedBy ? " oleh {$r->updatedBy->name}" : ''),
        ];
    }

    protected function fields(?Model $record): array
    {
        return [
            'name' => $this->field('Nama kelas', 'text', ['required', 'max:50']),
            'price_per_night' => $this->field('Tarif per malam (Rp)', 'number', ['required', 'numeric', 'between:0,99999999']),
            'facilities' => $this->field('Fasilitas', 'textarea', ['required', 'max:1000'], ['help' => 'Pisahkan dengan koma.']),
            'total_beds' => $this->field('Jumlah tempat tidur', 'number', ['required', 'integer', 'between:0,1000']),
            'available_beds' => $this->field('Tempat tidur kosong', 'number', ['required', 'integer', 'min:0', 'lte:total_beds']),
        ];
    }

    protected function details(Model $record): array
    {
        return parent::details($record) + ['Fasilitas' => $record->facilities];
    }

    protected function prepare(array $data, ?Model $record): array
    {
        return $data + ['updated_by' => auth('admin')->id()];
    }
}
