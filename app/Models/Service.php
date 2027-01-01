<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
        'price' => 'decimal:2',
    ];

    public function specialist(): BelongsTo
    {
        return $this->belongsTo(Specialist::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public const CATEGORIES = [
        'poliklinik' => 'Poliklinik',
        'penunjang' => 'Penunjang medis',
        'mcu' => 'Medical check-up',
        'igd' => 'Gawat darurat',
        'rawat_inap' => 'Rawat inap',
    ];

    /** Layanan tanpa harga (mis. IGD) hanya berisi informasi dan tidak bisa diorder. */
    public function canBeOrdered(): bool
    {
        return $this->is_active && $this->price !== null && in_array($this->category, ['penunjang', 'mcu']);
    }

    public function icon(): string
    {
        return $this->specialist?->icon ?: match (true) {
            str_contains(strtolower($this->name), 'radiologi') => 'scan-line',
            str_contains(strtolower($this->name), 'telekonsultasi') => 'video',
            str_contains(strtolower($this->name), 'ambulans') => 'ambulance',
            $this->category === 'mcu' => 'clipboard-check',
            $this->category === 'igd' => 'siren',
            $this->category === 'rawat_inap' => 'bed',
            default => 'flask-conical',
        };
    }
}
