<?php

namespace App\Http\Controllers\Admin;

use App\Models\AiKnowledgeBase;
use Illuminate\Database\Eloquent\Model;

class KnowledgeBaseController extends CrudController
{
    protected string $model = AiKnowledgeBase::class;

    protected string $route = 'basis-jawaban';

    protected string $title = 'Basis jawaban Leona AI';

    protected array $search = ['question', 'keywords', 'answer'];

    protected function columns(): array
    {
        return [
            'Contoh pertanyaan' => fn ($r) => $r->question,
            'Topik' => fn ($r) => AiKnowledgeBase::CATEGORIES[$r->category],
            'Kata kunci' => fn ($r) => $r->keywords,
            'Dipakai' => fn ($r) => $r->chatLogs()->count().' kali',
            'Status' => fn ($r) => $this->yesNo($r->is_active),
        ];
    }

    protected function fields(?Model $record): array
    {
        return [
            'question' => $this->field('Contoh pertanyaan', 'text', ['required', 'max:255']),
            'category' => $this->field('Topik', 'select', ['required', 'in:'.implode(',', array_keys(AiKnowledgeBase::CATEGORIES))], ['options' => AiKnowledgeBase::CATEGORIES]),
            'keywords' => $this->field('Kata kunci', 'text', ['required', 'max:255'], ['help' => 'Pisahkan dengan koma, mis. bpjs, rujukan, faskes']),
            'answer' => $this->field('Jawaban', 'textarea', ['required', 'max:2000'], ['help' => 'Bisa memakai {igd_phone}, {call_center}, {whatsapp}, {address}, {visiting_noon}, {visiting_evening}. Isinya mengikuti Pengaturan RS.']),
            'is_active' => $this->activeField('Dipakai Leona AI'),
        ];
    }

    protected function details(Model $record): array
    {
        return parent::details($record) + ['Jawaban' => $record->answer];
    }

    protected function filters(): array
    {
        return ['category' => ['Semua topik', AiKnowledgeBase::CATEGORIES]];
    }
}
