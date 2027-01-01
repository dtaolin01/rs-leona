<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Doctor extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function specialist(): BelongsTo
    {
        return $this->belongsTo(Specialist::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(DoctorSchedule::class);
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(DoctorLeave::class);
    }

    public function testimonials(): HasMany
    {
        return $this->hasMany(Testimonial::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** Ringkasan jadwal, mis. "Sen, Rab 08.00–12.00" */
    public function scheduleSummary(): string
    {
        return $this->schedules->where('is_active', true)
            ->sortBy(fn ($s) => array_search($s->day, DoctorSchedule::DAYS))
            ->groupBy(fn ($s) => $s->hours())
            ->map(fn ($group, $hours) => $group->map(fn ($s) => __(ucfirst(substr($s->day, 0, 3))))->implode(', ').' '.$hours)
            ->implode('; ') ?: 'Jadwal belum tersedia';
    }

    /** Huruf awal nama untuk dokter yang belum punya foto. */
    public function initials(): string
    {
        $name = preg_replace('/^(drg?|Rr|I)\.?\s+|^Rr\.\s+/', '', preg_replace('/^drg?\.\s*/', '', explode(',', $this->name)[0]));

        return collect(explode(' ', $name))->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('');
    }

    public function isOnLeave(string $date): bool
    {
        return $this->leaves->contains(fn ($l) => $l->start_date->toDateString() <= $date && $l->end_date->toDateString() >= $date);
    }
}
