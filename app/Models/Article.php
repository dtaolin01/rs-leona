<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Article extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public const CATEGORIES = ['tips' => 'Tips kesehatan', 'promo' => 'Promo', 'berita' => 'Berita RS'];

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->latest('published_at');
    }
}
