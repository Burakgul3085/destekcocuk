<?php

namespace App\Models\Concerns;

use App\Support\Redirects;
use Illuminate\Support\Str;

/** Sayfa adresi boş bırakılırsa addan üretilir; aynısı varsa sonuna sayı eklenir. */
trait HasSlug
{
    protected static function bootHasSlug(): void
    {
        static::saving(function ($model) {
            if (blank($model->slug)) {
                $model->slug = static::freeSlug($model->activityTitle(), $model->getKey());
            }
        });
        // Adres değişince eski adres yeni adrese yönlenir
        static::updating(function ($model) {
            if ($model->isDirty('slug') && filled($model->getOriginal('slug'))) {
                Redirects::moved($model, $model->getOriginal('slug'), $model->slug);
            }
        });
    }

    public static function freeSlug(string $from, mixed $ignore = null): string
    {
        $base = Str::limit(Str::slug($from, '-', 'tr'), 100, '') ?: 'kayit';

        for ($slug = $base, $i = 2; static::withTrashed()->where('slug', $slug)->whereKeyNot($ignore)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
