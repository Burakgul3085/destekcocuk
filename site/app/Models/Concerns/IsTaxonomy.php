<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/** Yaş grubu, tür ve blog kategorisi gibi, panelden eklenip sıralanan başlıklar */
trait IsTaxonomy
{
    use HasLocales, HasSlug, RecordsActivity, Translates, Trashable;

    protected function initializeIsTaxonomy(): void
    {
        $this->mergeFillable(['name', 'slug', 'sort']);
        $this->mergeCasts(['name' => 'array']);
    }

    protected static function bootIsTaxonomy(): void
    {
        static::creating(function ($model) {
            $model->sort ??= (int) static::max('sort') + 1;
        });
        static::addGlobalScope('order', fn (Builder $query) => $query->orderBy($query->qualifyColumn('sort'))->orderBy($query->qualifyColumn('id')));
    }

    public static function translatable(): array
    {
        return ['name'];
    }

    public function label(): string
    {
        return $this->localized('name');
    }

    public function activityTitle(): string
    {
        return $this->localized('name', 'tr');
    }

    public static function activityFields(): array
    {
        return ['name' => 'Ad', 'slug' => 'Adres'];
    }
}
