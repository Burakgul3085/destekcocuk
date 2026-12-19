<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Yaş grubu ve tür gibi, panelden eklenip sıralanan kitap başlıkları */
trait IsTaxonomy
{
    use HasLocales, HasSlug, RecordsActivity, Trashable;

    abstract public function books(): BelongsToMany;

    protected function initializeIsTaxonomy(): void
    {
        $this->mergeFillable(['name', 'slug', 'sort']);
        $this->mergeCasts(['name' => 'array']);
    }

    protected static function bootIsTaxonomy(): void
    {
        static::creating(fn ($model) => $model->sort ??= (int) static::max('sort') + 1);
        static::addGlobalScope('order', fn (Builder $query) => $query->orderBy($query->qualifyColumn('sort'))->orderBy($query->qualifyColumn('id')));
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
