<?php

namespace App\Filament\Support;

use App\Filament\Resources\AgeGroups\AgeGroupResource;
use App\Filament\Resources\Genres\GenreResource;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Enums\SubNavigationPosition;

/** Yaş grupları ve türler menüde tek satır, ekranda iki sekmedir */
trait AgesAndGenres
{
    /** @return list<NavigationItem> */
    public function getSubNavigation(): array
    {
        return array_map(fn (string $resource, string $name) => NavigationItem::make($name)->icon($resource::getNavigationIcon())->url($resource::getUrl())
            ->isActiveWhen(fn () => static::getResource() === $resource), [AgeGroupResource::class, GenreResource::class], ['Yaş grupları', 'Türler']);
    }

    public static function getSubNavigationPosition(): SubNavigationPosition
    {
        return SubNavigationPosition::Top;
    }
}
