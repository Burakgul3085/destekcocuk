<?php

namespace App\Models;

use App\Models\Concerns\HasLocales;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Translates;
use App\Models\Concerns\Trashable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'description', 'color', 'is_published', 'sort'])]
class Series extends Model
{
    use HasFactory, HasLocales, HasSeo, HasSlug, RecordsActivity, Translates, Trashable;

    protected $table = 'series';

    protected $casts = ['description' => 'array', 'is_published' => 'boolean'];

    public static function translatable(): array
    {
        return ['description', 'seo'];
    }

    protected static function booted(): void
    {
        static::creating(function (Series $series) {
            $series->sort ??= (int) static::max('sort') + 1;
        });
    }

    public function books(): HasMany
    {
        return $this->hasMany(Book::class)->orderByRaw('series_no is null, series_no')->orderBy('id');
    }

    /** Sitede görünen: yayında olan ve en az bir görünen kitabı bulunan */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true)->whereHas('books', fn ($q) => $q->published());
    }

    public static function activityNoun(): string
    {
        return 'seriyi';
    }

    public static function activityFields(): array
    {
        return ['seo' => 'Google görünüşü', 'name' => 'Ad', 'description' => 'Tanıtım', 'color' => 'Renk', 'is_published' => 'Yayında', 'slug' => 'Adres'];
    }

    public static function trashLabel(): string
    {
        return 'Seri';
    }
}
