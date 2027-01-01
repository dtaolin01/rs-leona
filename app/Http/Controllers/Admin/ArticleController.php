<?php

namespace App\Http\Controllers\Admin;

use App\Models\Article;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ArticleController extends CrudController
{
    protected string $model = Article::class;

    protected string $route = 'artikel';

    protected string $title = 'Artikel';

    protected array $search = ['title', 'content'];

    protected array $with = ['admin'];

    protected function columns(): array
    {
        return [
            'Judul' => fn ($r) => $r->title,
            'Kategori' => fn ($r) => Article::CATEGORIES[$r->category],
            'Penulis' => fn ($r) => $r->admin->name,
            'Terbit' => fn ($r) => $r->published_at ? tanggal($r->published_at, 'D MMM YYYY') : '–',
            'Status' => fn ($r) => $this->yesNo($r->is_published, 'Terbit', 'Draf'),
        ];
    }

    protected function fields(?Model $record): array
    {
        return [
            'title' => $this->field('Judul', 'text', ['required', 'max:200']),
            'category' => $this->field('Kategori', 'select', ['required', 'in:'.implode(',', array_keys(Article::CATEGORIES))], ['options' => Article::CATEGORIES]),
            'cover_image' => $this->imageField('Gambar sampul'),
            'content' => $this->field('Isi', 'textarea', ['required', 'max:20000'], ['rows' => 14, 'help' => 'Pisahkan paragraf dengan baris kosong.']),
            'is_published' => $this->field('Terbitkan', 'checkbox', ['nullable'], ['default' => false]),
        ];
    }

    protected function details(Model $record): array
    {
        return parent::details($record) + ['Isi' => $record->content];
    }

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

    protected function filters(): array
    {
        return ['category' => ['Semua kategori', Article::CATEGORIES]];
    }
}
