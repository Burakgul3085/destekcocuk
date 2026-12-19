<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use App\Support\Texts;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Sitedeki düğme, başlık ve uyarı yazıları. Satırlar config/metinler.php'den gelir, panelden eklenip silinmez. */
#[Fillable(['tr', 'en'])]
class UiText extends Model
{
    use RecordsActivity;

    protected static function booted(): void
    {
        static::saved(fn () => Texts::forget());
    }

    public function activityTitle(): string
    {
        return Texts::definition($this->key)['label'] ?? $this->key;
    }

    public static function activityNoun(): string
    {
        return 'site yazısını';
    }

    public static function activityFields(): array
    {
        return ['tr' => 'Türkçe', 'en' => 'İngilizce'];
    }
}
