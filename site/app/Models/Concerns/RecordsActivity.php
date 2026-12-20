<?php

namespace App\Models\Concerns;

use App\Models\Media;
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

    /** Numara yerine okunur ad yazılsın: kapak görseli → görselin adı */
    public function activityValue(string $field, mixed $value): mixed
    {
        return $value && in_array($field, ['front_id', 'back_id', 'spine_id', 'cover_id', 'photo_id'], true) ? Media::withTrashed()->find($value)?->name : $value;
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
