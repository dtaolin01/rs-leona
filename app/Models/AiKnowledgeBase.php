<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiKnowledgeBase extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function chatLogs(): HasMany
    {
        return $this->hasMany(AiChatLog::class, 'knowledge_base_id');
    }

    public const CATEGORIES = ['jadwal' => 'Jadwal', 'reservasi' => 'Reservasi', 'bpjs' => 'BPJS & asuransi', 'layanan' => 'Layanan', 'umum' => 'Umum', 'darurat' => 'Darurat'];
}
