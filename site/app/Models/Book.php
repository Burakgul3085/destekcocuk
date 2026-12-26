<?php

namespace App\Models;

use App\Models\Concerns\HasComments;
use App\Models\Concerns\HasLocales;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Translates;
use App\Models\Concerns\Trashable;
use App\Support\Settings;
use App\Support\Theme;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\URL;

/** Bütün dillerde ortak bilgiler. Fiyat, kapak, ISBN, sayfalar baskıdadır (Edition). */
#[Fillable(['title', 'title_en', 'slug', 'description', 'series_id', 'series_no', 'color', 'released_on', 'is_published'])]
class Book extends Model
{
    use HasComments, HasFactory, HasLocales, HasSeo, HasSlug, RecordsActivity, Translates, Trashable;

    /** Kart ve listelerde gereken ilişkiler */
    public const CARD = ['visibleEditions.front', 'visibleEditions.spine', 'authors', 'ageGroups'];

    /** Kitaplar sayfasının raflarında gerekenler: ilk iç sayfa ve seri ayracı da görünür */
    public const LISTED = [...self::CARD, 'visibleEditions.firstPage', 'series'];

    /** 3D duran kitaplarda (setler, seriler) gerekenler: arka kapak ve sırt da görünür */
    public const SHELF = [...self::CARD, 'visibleEditions.back'];

    protected $casts = ['description' => 'array', 'released_on' => 'date', 'is_published' => 'boolean'];

    public static function translatable(): array
    {
        return ['description', 'seo'];
    }

    protected static function booted(): void
    {
        // Veritabanı kendi silseydi sayfa dosyaları diskte kalırdı
        static::forceDeleting(function (Book $book) {
            $book->editions()->withTrashed()->get()->each->forceDelete();
        });
    }

    public function editions(): HasMany
    {
        return $this->hasMany(Edition::class)->orderBy('sort')->orderBy('id');
    }

    public function visibleEditions(): HasMany
    {
        return $this->editions()->where('is_published', true);
    }

    public function series(): BelongsTo
    {
        return $this->belongsTo(Series::class);
    }

    public function ageGroups(): BelongsToMany
    {
        return $this->belongsToMany(AgeGroup::class);
    }

    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class);
    }

    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(Person::class)->withPivotValue('role', 'author')->orderByPivot('id');
    }

    public function illustrators(): BelongsToMany
    {
        return $this->belongsToMany(Person::class)->withPivotValue('role', 'illustrator')->orderByPivot('id');
    }

    public function colourings(): HasMany
    {
        return $this->hasMany(Colouring::class)->orderByDesc('from_book')->orderBy('sort')->orderBy('id');
    }

    public function sets(): BelongsToMany
    {
        return $this->belongsToMany(BookSet::class);
    }

    /** Sitede görünen: yayında olan ve en az bir görünen baskısı bulunan */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_published'), true)->whereHas('visibleEditions');
    }

    #[Scope]
    protected function newest(Builder $query): void
    {
        $query->orderByRaw('coalesce(released_on, date(books.created_at)) desc')->orderByDesc('books.created_at')->orderByDesc('books.id');
    }

    /** İngilizce sitede girilmişse İngilizce adı, yoksa Türkçesi */
    public function label(): string
    {
        return app()->getLocale() === 'en' && filled($this->title_en) ? $this->title_en : $this->title;
    }

    /** Önce istenen dilin, sonra sitenin dilinin baskısı; yoksa ilk sıradaki */
    public function edition(?string $language = null): ?Edition
    {
        $all = $this->visibleEditions;

        return ($language ? $all->firstWhere('language', $language) : null) ?? $all->firstWhere('language', app()->getLocale()) ?? $all->first();
    }

    public function isLive(): bool
    {
        return $this->is_published && ! $this->trashed() && ($this->getAttributes()['visible_editions_exists'] ?? $this->visibleEditions()->exists());
    }

    /** Yayındaki bir serinin kaçıncı kitabı; bilinmiyorsa boş (series yüklenmiş olmalı) */
    public function seriesLabel(): ?string
    {
        return $this->series_no && $this->series?->is_published ? str_replace(':no', $this->series_no, t('seri.kacinci')) : null;
    }

    /** Yayında olmayan kitabı görmek için bir saat çalışan adres; yalnız panelden üretilir */
    public function draftUrl(): string
    {
        return URL::temporarySignedRoute('tr.books.show', now()->addHour(), ['slug' => $this->slug]);
    }

    /** @return list<string> Açıktan koyuya beş ton: elle seçilen renkten, yoksa kapağın kendi renginden */
    public function tones(?Edition $edition = null): array
    {
        return Theme::tones($this->color ?: ($edition ?? $this->edition())?->front?->color);
    }

    public static function commentType(): string
    {
        return 'kitap';
    }

    public function commentsOpen(): bool
    {
        return (bool) Settings::get('comments.books');
    }

    public function activityTitle(): string
    {
        return $this->title;
    }

    public static function activityNoun(): string
    {
        return 'kitabı';
    }

    public static function activityFields(): array
    {
        return ['seo' => 'Google görünüşü',
            'title' => 'Ad', 'title_en' => 'İngilizce adı', 'description' => 'Tanıtım', 'series_no' => 'Serideki sırası', 'color' => 'Renk',
            'released_on' => 'Çıkış tarihi', 'is_published' => 'Yayında', 'slug' => 'Adres',
        ];
    }

    public static function trashLabel(): string
    {
        return 'Kitap';
    }
}
