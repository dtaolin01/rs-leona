<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Dasar semua menu data master (create, update, delete, overview, detail).
 * Tiap menu cukup menentukan model, kolom tabel, isian form, dan aturan validasinya.
 */
abstract class CrudController extends Controller
{
    /** @var class-string<Model> */
    protected string $model;

    protected string $route;      // mis. "dokter" -> admin.dokter.index

    protected string $title;      // judul halaman, mis. "Dokter"

    protected array $search = []; // kolom yang bisa dicari

    protected array $with = [];   // relasi yang dimuat

    protected bool $canCreate = true;

    protected bool $canEdit = true;

    protected bool $canDelete = true;

    /** Judul kolom => fungsi isi kolom di halaman overview. */
    abstract protected function columns(): array;

    /** Nama kolom => [label, tipe, rules, opsi/keterangan]. */
    protected function fields(?Model $record): array
    {
        return [];
    }

    /** Baris detail; secara bawaan sama dengan kolom overview. */
    protected function details(Model $record): array
    {
        return array_map(fn ($cell) => $cell($record), $this->columns());
    }

    /** Pilihan filter di atas tabel: nama kolom => [label, opsi]. */
    protected function filters(): array
    {
        return [];
    }

    protected function query(): Builder
    {
        return $this->model::query()->with($this->with)->latest('id');
    }

    /** Untuk menyesuaikan data sebelum disimpan. */
    protected function prepare(array $data, ?Model $record): array
    {
        return $data;
    }

    protected function name(Model $record): string
    {
        return (string) ($record->name ?? $record->full_name ?? $record->title ?? $record->question ?? "#{$record->id}");
    }

    public function index(Request $request)
    {
        $query = $this->query();
        if ($term = trim((string) $request->query('cari'))) {
            $query->where(function ($q) use ($term) {
                foreach ($this->search as $column) {
                    if (str_contains($column, '.')) {
                        [$relation, $name] = explode('.', $column);
                        $q->orWhereRelation($relation, $name, 'like', "%{$term}%");
                    } else {
                        $q->orWhere($column, 'like', "%{$term}%");
                    }
                }
            });
        }
        foreach ($this->filters() as $column => [$label, $options]) {
            $value = (string) $request->query($column);
            if ($value !== '' && array_key_exists($value, $options)) {
                $query->where($column, $value);
            }
        }

        return view('admin.crud.index', $this->shared() + [
            'records' => $query->paginate(15)->withQueryString(),
            'columns' => $this->columns(),
            'filters' => $this->filters(),
            'searchable' => $this->search !== [],
        ]);
    }

    public function show(int $id)
    {
        $record = $this->model::with($this->with)->findOrFail($id);

        return view('admin.crud.show', $this->shared() + ['record' => $record, 'name' => $this->name($record), 'details' => $this->details($record)]);
    }

    public function create()
    {
        abort_unless($this->canCreate, 404);

        return view('admin.crud.form', $this->shared() + ['record' => null, 'fields' => $this->fields(null)]);
    }

    public function store(Request $request)
    {
        abort_unless($this->canCreate, 404);
        $record = $this->model::create($this->validated($request, null));
        ActivityLog::record('create', $record, "{$this->title}: {$this->name($record)}");

        return redirect()->route("admin.{$this->route}.show", $record->id)->with('success', 'Data ditambahkan.');
    }

    public function edit(int $id)
    {
        abort_unless($this->canEdit, 404);
        $record = $this->model::findOrFail($id);

        return view('admin.crud.form', $this->shared() + ['record' => $record, 'fields' => $this->fields($record), 'name' => $this->name($record)]);
    }

    public function update(Request $request, int $id)
    {
        abort_unless($this->canEdit, 404);
        $record = $this->model::findOrFail($id);
        $record->update($this->validated($request, $record));
        ActivityLog::record('update', $record, "{$this->title}: {$this->name($record)}");

        return redirect()->route("admin.{$this->route}.show", $record->id)->with('success', 'Perubahan disimpan.');
    }

    public function destroy(int $id)
    {
        abort_unless($this->canDelete, 404);
        $record = $this->model::findOrFail($id);
        try {
            $record->delete();
        } catch (QueryException) {
            return back()->with('error', "\"{$this->name($record)}\" masih dipakai data lain, jadi tidak bisa dihapus. Nonaktifkan saja bila sudah tidak dipakai.");
        }
        ActivityLog::record('delete', $record, "{$this->title}: {$this->name($record)}");

        return redirect()->route("admin.{$this->route}.index")->with('success', 'Data dihapus.');
    }

    private function shared(): array
    {
        return ['title' => $this->title, 'route' => $this->route, 'canCreate' => $this->canCreate, 'canEdit' => $this->canEdit, 'canDelete' => $this->canDelete];
    }

    private function validated(Request $request, ?Model $record): array
    {
        $fields = $this->fields($record);
        $data = $request->validate(
            array_map(fn ($f) => $f['rules'], $fields),
            [],
            array_map(fn ($f) => strtolower($f['label']), $fields)
        );

        foreach ($fields as $key => $field) {
            if ($field['type'] === 'checkbox') {
                $data[$key] = $request->boolean($key);
            }
            if ($field['type'] === 'image') {
                unset($data[$key]);
                if ($request->file($key) instanceof UploadedFile) {
                    $data[$key] = $this->storeImage($request->file($key));
                }
            }
        }

        return $this->prepare($data, $record);
    }

    /** Disimpan langsung di public/uploads supaya tidak perlu "php artisan storage:link". */
    private function storeImage(UploadedFile $file): string
    {
        File::ensureDirectoryExists(public_path('uploads'));
        $name = Str::uuid().'.'.$file->extension();
        $file->move(public_path('uploads'), $name);

        return "uploads/{$name}";
    }

    protected function field(string $label, string $type, array $rules, array $extra = []): array
    {
        return ['label' => $label, 'type' => $type, 'rules' => $rules] + $extra;
    }

    protected function imageField(string $label): array
    {
        return $this->field($label, 'image', ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'], ['help' => 'JPG, PNG, atau WebP, maksimal 2 MB.']);
    }

    protected function activeField(string $label): array
    {
        return $this->field($label, 'checkbox', ['nullable'], ['default' => true]);
    }

    protected function yesNo(bool $value, string $yes = 'Aktif', string $no = 'Nonaktif'): \Illuminate\Support\HtmlString
    {
        return new \Illuminate\Support\HtmlString('<span class="badge '.($value ? 'ok' : 'off').'">'.($value ? $yes : $no).'</span>');
    }
}
