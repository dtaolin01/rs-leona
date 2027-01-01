<?php

namespace App\Http\Controllers\Admin;

use App\Models\Admin;
use Illuminate\Database\Eloquent\Model;

class AdminAccountController extends CrudController
{
    protected string $model = Admin::class;

    protected string $route = 'akun-admin';

    protected string $title = 'Akun admin';

    protected array $search = ['name', 'email'];

    protected function columns(): array
    {
        return [
            'Nama' => fn ($r) => $r->name,
            'Email' => fn ($r) => $r->email,
            'Aktivitas terakhir' => fn ($r) => ($last = $r->activityLogs()->max('created_at')) ? tanggal($last, 'D MMM YYYY, HH.mm') : '–',
        ];
    }

    protected function fields(?Model $record): array
    {
        return [
            'name' => $this->field('Nama', 'text', ['required', 'max:150']),
            'email' => $this->field('Email', 'email', ['required', 'email', 'max:150', 'unique:'.Admin::class.',email,'.$record?->id]),
            'password' => $this->field('Password', 'password', [$record ? 'nullable' : 'required', 'string', 'min:8', 'max:72'], [
                'help' => $record ? 'Kosongkan bila tidak ingin mengganti password.' : 'Minimal 8 karakter.',
            ]),
        ];
    }

    protected function prepare(array $data, ?Model $record): array
    {
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        return $data;
    }

    public function destroy(int $id)
    {
        if ($id === auth('admin')->id()) {
            return back()->with('error', 'Anda tidak bisa menghapus akun sendiri.');
        }
        if (Admin::findOrFail($id)->activityLogs()->exists()) {
            return back()->with('error', 'Akun ini punya catatan di log aktivitas, jadi tidak bisa dihapus. Ganti password-nya untuk menutup akses.');
        }

        return parent::destroy($id);
    }
}
