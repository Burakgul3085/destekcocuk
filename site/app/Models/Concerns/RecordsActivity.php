<?php

namespace App\Models\Concerns;

use App\Support\Activity;

/**
 * Kaydın eklenmesini, değişmesini, silinmesini okunur cümlelerle günlüğe yazar.
 * Günlüğe yalnız activityFields() içinde adı geçen alanlar girer; şifre gibi alanlar hiç girmez.
 */
trait RecordsActivity
{
    /** "Ayşe, “Kapak” adlı görseli sildi." cümlesindeki "görseli" */
    abstract public static function activityNoun(): string;

    /** @return array<string, string> alan => okunur ad */
    abstract public static function activityFields(): array;

    public function activityTitle(): string
    {
        return (string) $this->getAttribute('name');
    }

    protected static function bootRecordsActivity(): void
    {
        static::created(fn ($model) => Activity::record('created', $model));
        static::deleted(fn ($model) => Activity::record(method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting() ? 'deleted' : 'purged', $model));
        if (method_exists(static::class, 'restored')) { // yalnız çöp kutusuna giden türlerde var
            static::restored(fn ($model) => Activity::record('restored', $model));
        }
        static::updated(function ($model) {
            if ($changes = Activity::diff($model)) {
                Activity::record('updated', $model, $changes);
            }
        });
    }
}
