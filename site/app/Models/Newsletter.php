<?php

namespace App\Models;

use App\Enums\NewsletterStatus;
use App\Models\Concerns\HasLocales;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Trashable;
use App\Support\Blocks;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Panelde hazırlanan bülten. Gönderimi App\Support\Mailing yapar. */
#[Fillable(['subject', 'intro', 'body', 'audience'])]
class Newsletter extends Model
{
    use HasLocales, RecordsActivity, Trashable;

    public const AUDIENCES = ['hepsi' => 'Bütün üyeler', 'tr' => 'Yalnız Türkçe üyeler', 'en' => 'Yalnız İngilizce üyeler'];

    protected $attributes = ['status' => 'taslak', 'audience' => 'hepsi'];

    protected $casts = ['subject' => 'array', 'intro' => 'array', 'body' => 'array', 'status' => NewsletterStatus::class, 'started_at' => 'datetime', 'finished_at' => 'datetime'];

    public function deliveries(): HasMany
    {
        return $this->hasMany(NewsletterDelivery::class);
    }

    public function editable(): bool
    {
        return $this->status === NewsletterStatus::Draft;
    }

    public function activityTitle(): string
    {
        return $this->localized('subject', 'tr');
    }

    public static function activityNoun(): string
    {
        return 'bülteni';
    }

    public static function activityFields(): array
    {
        return ['subject' => 'Konu', 'intro' => 'Ön yazı', 'body' => 'İçerik', 'audience' => 'Kime'];
    }

    public function activityValue(string $field, mixed $value): mixed
    {
        return match ($field) {
            'body' => Blocks::plain((array) $value, 'tr'),
            'audience' => self::AUDIENCES[$value] ?? $value,
            default => $value,
        };
    }

    public static function trashLabel(): string
    {
        return 'Bülten';
    }
}
