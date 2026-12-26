<?php

namespace App\Models;

use App\Models\Concerns\HasLocales;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Translates;
use App\Models\Concerns\Trashable;
use App\Support\Blocks;
use App\Support\Legal;
use App\Support\Showcase;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

/** Hakkımızda, KVKK, çerez politikası gibi panelden yazılan sayfalar */
#[Fillable(['title', 'slug', 'description', 'body', 'legal', 'summary', 'is_published', 'auto_translate'])]
class Page extends Model
{
    use HasLocales, HasSeo, HasSlug, RecordsActivity, Translates, Trashable;

    /** Sitenin ve panelin kullandığı adresler */
    public const RESERVED = ['kitaplar', 'books', 'seriler', 'series', 'setler', 'sets', 'yazarlar-cizerler', 'authors', 'blog', 'ara', 'search', 'git', 'yorum', 'en', 'tr', 'yonetim', 'livewire', 'up', 'storage', 'build', 'gorsel', 'toplu-alim', 'iletisim', 'contact', 'bulk-orders', 'bulten', 'newsletter', 'form', 'sayac', 'boyama', 'colouring', 'boyama-bitti'];

    protected static function booted(): void
    {
        static::saving(function (Page $page) {
            if (in_array($page->slug, self::RESERVED, true)) {
                $page->slug = self::freeSlug("{$page->slug}-sayfasi", $page->getKey());
            }
        });
    }

    protected $casts = ['title' => 'array', 'description' => 'array', 'body' => 'array', 'summary' => 'array', 'is_published' => 'boolean', 'auto_translate' => 'boolean'];

    protected $attributes = ['auto_translate' => false];

    public static function translatable(): array
    {
        return ['title', 'description', 'summary', 'body', 'seo'];
    }

    /** KVKK ve çerez metni gibi hukuki yazılar programa bırakılmaz; hangi sayfanın çevrileceğini yönetici seçer */
    public function translatesItself(): bool
    {
        return $this->auto_translate;
    }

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
        return ['seo' => 'Google görünüşü', 'title' => 'Başlık', 'description' => 'Arama motoru açıklaması', 'body' => 'İçerik', 'legal' => 'Görünüş', 'summary' => 'Kısaca kutusu / giriş yazısı', 'is_published' => 'Yayında', 'slug' => 'Adres'];
    }

    public function activityValue(string $field, mixed $value): mixed
    {
        return match ($field) {
            'body' => Blocks::plain((array) $value, 'tr'),
            'legal' => $value === Showcase::LOOK ? 'Tanıtım sayfası' : Legal::LOOKS[$value][0] ?? 'Normal sayfa',
            default => $value,
        };
    }

    public static function trashLabel(): string
    {
        return 'Sayfa';
    }
}
