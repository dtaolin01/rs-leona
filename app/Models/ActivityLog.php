<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public const ACTIONS = ['create' => 'Tambah', 'update' => 'Ubah', 'delete' => 'Hapus', 'status' => 'Ubah status'];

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
}
