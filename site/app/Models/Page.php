<?php

namespace App\Models;

use App\Models\Concerns\HasLocales;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Trashable;
use App\Support\Blocks;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

/** Hakkımızda, KVKK, çerez politikası gibi panelden yazılan sayfalar */
#[Fillable(['title', 'slug', 'description', 'body', 'is_published'])]
class Page extends Model
{
    use HasLocales, HasSlug, RecordsActivity, Trashable;

    /** Sitenin ve panelin kullandığı adresler */
    public const RESERVED = ['kitaplar', 'books', 'seriler', 'series', 'setler', 'sets', 'yazarlar-cizerler', 'authors', 'blog', 'ara', 'search', 'git', 'yorum', 'en', 'tr', 'yonetim', 'livewire', 'up', 'storage', 'build', 'gorsel', 'toplu-alim', 'iletisim', 'contact', 'bulk-orders', 'bulten', 'newsletter', 'form'];

    protected static function booted(): void
    {
        static::saving(function (Page $page) {
            if (in_array($page->slug, self::RESERVED, true)) {
                $page->slug = self::freeSlug("{$page->slug}-sayfasi", $page->getKey());
            }
        });
    }

    protected $casts = ['title' => 'array', 'description' => 'array', 'body' => 'array', 'is_published' => 'boolean'];

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    public function isLive(): bool
    {
        return $this->is_published && ! $this->trashed();
    }

    public function label(): string
    {
        return $this->localized('title');
    }

    public function draftUrl(): string
    {
        return URL::temporarySignedRoute('tr.pages.show', now()->addHour(), ['slug' => $this->slug]);
    }

    public function activityTitle(): string
    {
        return $this->localized('title', 'tr');
    }

    public static function activityNoun(): string
    {
        return 'sayfayı';
    }

    public static function activityFields(): array
    {
        return ['title' => 'Başlık', 'description' => 'Arama motoru açıklaması', 'body' => 'İçerik', 'is_published' => 'Yayında', 'slug' => 'Adres'];
    }

    public function activityValue(string $field, mixed $value): mixed
    {
        return $field === 'body' ? Blocks::plain((array) $value, 'tr') : $value;
    }

    public static function trashLabel(): string
    {
        return 'Sayfa';
    }
}
