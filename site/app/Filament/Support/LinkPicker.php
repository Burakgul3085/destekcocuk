<?php

namespace App\Filament\Support;

use App\Support\Activity;
use Filament\Forms\Components\Select;
use Illuminate\Database\Eloquent\Model;

/**
 * Kaydı başka kayıtlara bağlayan çoklu seçim (yazarlar, yaş grupları, setteki kitaplar).
 * Seçim sırasını korur, değişikliği okunur adlarla günlüğe yazar ve sitedeki hazır sayfaları yeniletir.
 */
class LinkPicker
{
    /** @param class-string<Model> $model */
    public static function make(string $relation, string $label, string $model, bool $ordered = false): Select
    {
        $titles = fn () => $model::query()->get()->mapWithKeys(fn (Model $m) => [$m->getKey() => $m->activityTitle()]);

        return Select::make($relation)
            ->label($label)
            ->multiple()
            ->searchable()
            ->dehydrated(false)
            ->options(fn () => $ordered ? $titles()->sort(collator_create('tr')->compare(...))->all() : $titles()->all())
            ->loadStateFromRelationshipsUsing(fn (Select $component, Model $record) => $component->state($record->{$relation}()->get()->modelKeys()))
            ->saveRelationshipsUsing(fn (Model $record, $state) => self::save($record, $relation, $label, array_values(array_unique(array_map(intval(...), (array) $state))), $ordered));
    }

    /** @param list<int> $new */
    private static function save(Model $record, string $relation, string $label, array $new, bool $ordered): void
    {
        $before = $record->{$relation}()->get();
        $old = $before->modelKeys();

        if ($ordered ? $old === $new : ! array_diff($old, $new) && ! array_diff($new, $old)) {
            return;
        }

        // Yalnız görünen bağlar kaldırılır; çöp kutusundaki kişinin bağı durur, geri yüklenince yerine gelir
        $record->{$relation}()->detach($old);
        $record->{$relation}()->attach($new);

        if (! $record->wasRecentlyCreated) {
            $names = fn ($items) => $items->map->activityTitle()->join(', ');
            Activity::record('updated', $record, Activity::compare($label, $names($before), $names($record->{$relation}()->get())));
        }
        $record->touch();
    }
}
