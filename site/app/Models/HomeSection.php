<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Translates;
use App\Models\Concerns\Trashable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Ana sayfada sahnenin altındaki bölümler; sırası ve içeriği panelden gelir (App\Support\Home) */
#[Fillable(['type', 'data', 'is_visible', 'sort'])]
class HomeSection extends Model
{
    use RecordsActivity, Translates, Trashable;

    public const TYPES = [
        'raf' => 'Kitap rafı', 'seri' => 'Öne çıkan seri', 'onizleme' => 'Sayfaları çevrilen kitap', 'setler' => 'Setler', 'boyama' => 'Boyama atölyesi',
        'kisiler' => 'Yazar ve çizerlerin evi', 'blog' => 'Blog yazıları', 'toplu' => 'Toplu alım', 'bulten' => 'Bülten üyeliği', 'yazi' => 'Yazı ve görsel',
    ];

    private const TEXTS = ['baslik', 'metin', 'dugme'];

    protected $casts = ['data' => 'array', 'is_visible' => 'boolean'];

    public static function translatable(): array
    {
        return ['data'];
    }

    protected static function booted(): void
    {
        static::creating(function (HomeSection $s) {
            $s->sort ??= (int) static::max('sort') + 1;
        });
    }

    /** {"tr","en"} tutan alan; İngilizcesi boşsa Türkçesi */
    public function text(string $key, ?string $locale = null): string
    {
        $value = (array) ($this->data[$key] ?? []);

        return (string) (($value[$locale ?? app()->getLocale()] ?? null) ?: ($value['tr'] ?? ''));
    }

    public function activityTitle(): string
    {
        return $this->text('baslik', 'tr') ?: (self::TYPES[$this->type] ?? $this->type);
    }

    public static function activityNoun(): string
    {
        return 'ana sayfa bölümünü';
    }

    public static function activityFields(): array
    {
        return ['data' => 'İçerik', 'is_visible' => 'Görünür'];
    }

    /** Ham kayıt yerine okunur özet */
    public function activityValue(string $field, mixed $value): mixed
    {
        if ($field !== 'data') {
            return $value;
        }
        $value = is_string($value) ? json_decode($value, true) : (array) $value;

        return collect(self::TEXTS)->map(fn ($key) => trim(strip_tags(implode(' / ', array_filter((array) ($value[$key] ?? []))))))
            ->merge(collect($value)->except(self::TEXTS)->filter(fn ($v) => filled($v))->map(fn ($v, $key) => "{$key}: ".match (true) {
                is_bool($v) => $v ? 'açık' : 'kapalı', is_array($v) => implode(',', array_filter($v, is_scalar(...))), default => $v,
            }))->filter()->join('; ');
    }

    public static function trashLabel(): string
    {
        return 'Ana sayfa bölümü';
    }
}
