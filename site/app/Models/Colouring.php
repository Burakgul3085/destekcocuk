<?php

namespace App\Models;

use App\Models\Concerns\HasLocales;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Translates;
use App\Models\Concerns\Trashable;
use App\Support\ColouringStore;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** Sitede boyanan resim. Dosyalarını ve alan haritasını yalnız App\Support\ColouringStore yazar. */
#[Fillable(['title', 'slug', 'book_id', 'from_book', 'level', 'is_published', 'sort'])]
class Colouring extends Model
{
    use HasLocales, HasSeo, HasSlug, RecordsActivity, Translates, Trashable;

    /** Kolaydan zora; sitedeki adları "boyama.seviye.*" yazılarındadır */
    public const LEVELS = ['kolay' => 'Kolay (3-5 yaş)', 'orta' => 'Orta (6-8 yaş)', 'zor' => 'İnce işli (9 yaş ve üstü)'];

    protected $casts = ['title' => 'array', 'areas' => 'array', 'gaps' => 'array', 'from_book' => 'boolean', 'has_sample' => 'boolean', 'is_published' => 'boolean'];

    protected $attributes = ['level' => 'orta', 'from_book' => false, 'has_sample' => false, 'is_published' => false, 'finished' => 0];

    public static function translatable(): array
    {
        return ['title', 'seo'];
    }

    protected static function booted(): void
    {
        static::creating(function (Colouring $c) {
            $c->sort ??= (int) static::max('sort') + 1;
        });
        static::forceDeleted(fn (Colouring $c) => ColouringStore::forget($c->folder));
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_published'), true);
    }

    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort')->orderBy('id');
    }

    public function label(): string
    {
        return $this->localized('title');
    }

    /** Gittiği kitap; yayından kalktıysa gösterilmez */
    public function liveBook(): ?Book
    {
        return $this->book?->isLive() ? $this->book : null;
    }

    /** @param 'cizgi'|'renkli'|'kucuk'|'kucuk-renkli'|'alan' $file */
    public function url(string $file = 'cizgi'): string
    {
        return Storage::disk(ColouringStore::DISK)->url("boyama/{$this->folder}/{$file}.".($file === 'alan' ? 'png' : 'webp'));
    }

    /** Boyama ekranının ve ana sayfa bölümünün tarayıcıda kullandığı bilgiler @return array<string, mixed> */
    public function studio(): array
    {
        return ['no' => $this->id, 'surum' => $this->folder, 'en' => $this->width, 'boy' => $this->height, 'cizgi' => $this->url(), 'alan' => $this->url('alan'), 'renkli' => $this->has_sample ? $this->url('renkli') : null, 'alanlar' => $this->areas];
    }

    public function activityTitle(): string
    {
        return $this->localized('title', 'tr');
    }

    public static function activityNoun(): string
    {
        return 'boyama resmini';
    }

    public static function activityFields(): array
    {
        return ['seo' => 'Google görünüşü', 'title' => 'Ad', 'slug' => 'Adres', 'book_id' => 'Kitap', 'from_book' => 'Kitabın kendi resmi', 'level' => 'Kime göre', 'folder' => 'Resim', 'is_published' => 'Yayında'];
    }

    public function activityValue(string $field, mixed $value): mixed
    {
        return match ($field) {
            'book_id' => $value ? Book::withTrashed()->find($value)?->title : null,
            'level' => self::LEVELS[$value] ?? $value,
            'folder' => $value ? 'resim '.substr((string) $value, -4) : null,
            default => $value,
        };
    }

    public static function trashLabel(): string
    {
        return 'Boyama resmi';
    }
}
