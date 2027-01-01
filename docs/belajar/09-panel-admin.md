# 9. Panel admin

## Gunanya apa

Tempat petugas mengelola semua data. Masuknya lewat `/admin/masuk` dengan email dan password, terpisah dari pasien.

## File yang terlibat

| File | Tugasnya |
| --- | --- |
| `app/Http/Controllers/Admin/CrudController.php` | **Dasar semua menu data** |
| `app/Http/Controllers/Admin/DoctorController.php` dan kawan-kawan | Isi khusus tiap menu |
| `resources/views/admin/crud` | Tampilan daftar, detail, dan form bersama |
| `app/Models/ActivityLog.php` | Pencatat aktivitas |
| `app/Http/Controllers/Admin/SettingController.php` | Pengaturan RS |

## Ide utama: satu dasar untuk banyak menu

Menu Dokter, Spesialis, Artikel, Kamar, dan lainnya melakukan hal yang sama: daftar, cari, tambah, ubah, hapus. Kalau ditulis satu per satu, kodenya berulang belasan kali. Di sini semuanya **mewarisi** `CrudController`, dan tiap menu hanya menjawab:

1. Model apa?
2. Kolom apa yang tampil di tabel?
3. Isian apa di formnya, dan apa aturannya?

Contoh lengkap menu Cuti Dokter:

`app/Http/Controllers/Admin/LeaveController.php`

```php
class LeaveController extends CrudController
{
    protected string $model = DoctorLeave::class;

    protected string $route = 'cuti';

    protected string $title = 'Cuti dokter';

    protected array $search = ['reason', 'doctor.name'];

    protected array $with = ['doctor'];

    protected function columns(): array
    {
        return [
            'Dokter' => fn ($r) => $r->doctor->name,
            'Mulai' => fn ($r) => tanggal($r->start_date, 'D MMM YYYY'),
            'Selesai' => fn ($r) => tanggal($r->end_date, 'D MMM YYYY'),
            'Alasan' => fn ($r) => $r->reason ?: '–',
        ];
    }

    protected function fields(?Model $record): array
    {
        return [
            'doctor_id' => $this->field('Dokter', 'select', ['required', 'exists:'.Doctor::class.',id'], ['options' => Doctor::orderBy('name')->pluck('name', 'id')->all()]),
            'start_date' => $this->field('Mulai cuti', 'date', ['required', 'date']),
            'end_date' => $this->field('Selesai cuti', 'date', ['required', 'date', 'after_or_equal:start_date']),
            'reason' => $this->field('Alasan', 'text', ['nullable', 'max:255'], ['help' => 'Slot di tanggal cuti otomatis tidak bisa dipilih. Janji temu yang sudah ada perlu dibatalkan manual.']),
        ];
    }

    protected function name(Model $record): string
    {
        return 'Cuti '.$record->doctor->name;
    }
}
```

Itu saja. Halaman daftar, pencarian, filter, form, validasi, dan hapus sudah didapat dari induknya.

```mermaid
classDiagram
  CrudController <|-- DoctorController
  CrudController <|-- LeaveController
  CrudController <|-- ArticleController
  CrudController <|-- RoomClassController
  class CrudController {
    +index() +show() +create()
    +store() +edit() +update() +destroy()
    #columns()* #fields()
  }
```

## Kode penting

**Menyimpan data baru.**

`app/Http/Controllers/Admin/CrudController.php`

```php
public function store(Request $request)
{
    abort_unless($this->canCreate, 404);
    $record = $this->model::create($this->validated($request, null));
    ActivityLog::record('create', $record, "{$this->title}: {$this->name($record)}");

    return redirect()->route("admin.{$this->route}.show", $record->id)->with('success', 'Data ditambahkan.');
}
```

**Menghapus dengan aman.**

`app/Http/Controllers/Admin/CrudController.php`

```php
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
```

Bila data masih dipakai tabel lain, database menolak dan pengguna mendapat penjelasan, bukan halaman error.

**Mematikan fitur tertentu.** Log aktivitas tidak boleh diubah siapa pun, jadi:

`app/Http/Controllers/Admin/ActivityLogController.php`

```php
protected bool $canCreate = false;

protected bool $canEdit = false;

protected bool $canDelete = false;
```

**Mencatat aktivitas.**

`app/Models/ActivityLog.php`

```php
public static function record(string $action, Model $record, ?string $description = null): void
{
    self::create([
        'admin_id' => auth('admin')->id(),
        'action' => $action,
        'table_name' => $record->getTable(),
        'record_id' => $record->getKey(),
        'description' => $description,
    ]);
}
```

**Menyesuaikan data sebelum disimpan.** Artikel perlu alamat (slug) dan tanggal terbit otomatis, jadi ia menulis ulang fungsi `prepare`:

`app/Http/Controllers/Admin/ArticleController.php`

```php
protected function prepare(array $data, ?Model $record): array
{
    if (! $record) {
        $data['admin_id'] = auth('admin')->id();
        $base = Str::slug($data['title']) ?: 'artikel';
        $slug = $base;
        for ($i = 2; Article::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }
        $data['slug'] = $slug;
    }
    if ($data['is_published'] && ! $record?->published_at) {
        $data['published_at'] = now();
    }

    return $data;
}
```

## Menu yang tidak memakai CrudController

Reservasi, order, pembayaran, laporan, dashboard, dan pengaturan punya alur sendiri. Perubahan statusnya dibatasi daftar ini:

`app/Http/Controllers/Admin/ReservationController.php`

```php
public const NEXT = ['menunggu' => ['dikonfirmasi', 'dibatalkan'], 'dikonfirmasi' => ['selesai', 'dibatalkan'], 'selesai' => [], 'dibatalkan' => []];
```

Artinya reservasi yang sudah selesai tidak bisa dikembalikan ke menunggu.

## Coba sendiri

1. Tambahkan kolom **Jenis kelamin** ke daftar dokter: di `columns()` pada `app/Http/Controllers/Admin/DoctorController.php`, tambahkan
   ```php
   'JK' => fn ($r) => $r->gender ?? '–',
   ```
2. Ubah satu data, lalu cari catatannya di **Log Aktivitas**.
3. Coba hapus akun adminmu sendiri di **Akun Admin**.

## Pertanyaan yang mungkin muncul

**Kenapa tidak memakai paket admin jadi seperti Filament?**
Supaya kami memahami dan bisa menjelaskan setiap bagiannya.

**Konsep OOP apa yang dipakai?**
Pewarisan (`extends CrudController`), *abstract class* dan *abstract method* (`columns()` wajib diisi anaknya), serta *overriding* (`prepare()` ditulis ulang oleh artikel dan kamar).

**Apakah semua admin punya hak yang sama?**
Ya, saat ini hanya ada satu tingkat admin. Pembagian peran bisa menjadi pengembangan berikutnya.

---

[← Sebelumnya](08-halaman-publik.md) | [Daftar isi](README.md) | [Berikutnya →](10-laporan.md)
