<?php

namespace App\Models;

use App\Models\Concerns\HasLocales;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Translates;
use App\Models\Concerns\Trashable;
use App\Support\Links;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['place', 'heading', 'label', 'target', 'url', 'is_visible', 'sort'])]
class MenuItem extends Model
{
    use HasLocales, RecordsActivity, Translates, Trashable;

    public const PLACES = ['ust' => 'Üst menü', 'alt' => 'Alt menü', 'yasal' => 'En alt satır'];

    /** Alt menüdeki başlıklar */
    public const HEADINGS = ['yayin' => 'Yayınlar', 'kurumsal' => 'Kurumsal'];

    protected $casts = ['label' => 'array', 'is_visible' => 'boolean'];

    public static function translatable(): array
    {
        return ['label'];
    }

    protected static function booted(): void
    {
        static::creating(function (MenuItem $item) {
            $item->sort ??= (int) static::where('place', $item->place)->max('sort') + 1;
        });
    }

    /** Seçilmediyse gittiği yerden: kitap, seri, kişi ve yazılar Yayınlar, ötekiler Kurumsal */
    public function headingKey(): string
    {
        return isset(self::HEADINGS[$this->heading]) ? $this->heading
            : (preg_match('~^(sayfa:(books|series|sets|people|posts)\.|(yas|yas-sira|tur|seri|set|kitap|kisi|kategori|yazi):)~', (string) $this->target) ? 'yayin' : 'kurumsal');
    }

    public function activityTitle(): string
    {
        return $this->localized('label', 'tr') ?: (Links::name($this->target, $this->url) ?? 'Adsız bağlantı');
    }

    public static function activityNoun(): string
    {
        return 'menü bağlantısını';
    }

    public static function activityFields(): array
    {
        return ['label' => 'Yazı', 'target' => 'Gittiği yer', 'url' => 'Adres', 'place' => 'Yeri', 'heading' => 'Başlığı', 'is_visible' => 'Görünür'];
    }

    public function activityValue(string $field, mixed $value): mixed
    {
        return match ($field) {
            'target' => Links::name((string) $value, $this->url),
            'place' => self::PLACES[$value ?? ''] ?? $value,
            'heading' => self::HEADINGS[$value ?? ''] ?? 'Kendiliğinden',
            default => $value,
        };
    }

    public static function trashLabel(): string
    {
        return 'Menü bağlantısı';
    }
}
