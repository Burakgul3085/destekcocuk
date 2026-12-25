<?php

namespace App\Filament\Support;

use App\Filament\Resources\AgeGroups\AgeGroupResource;
use App\Filament\Resources\Genres\GenreResource;
use App\Filament\Resources\Newsletters\NewsletterResource;
use App\Filament\Resources\Subscribers\SubscriberResource;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Enums\SubNavigationPosition;

/** Menüde tek satır, ekranda iki sekme olan listeler */
trait SharesScreen
{
    /** @return list<NavigationItem> */
    public function getSubNavigation(): array
    {
        $tabs = collect([
            [AgeGroupResource::class => 'Yaş grupları', GenreResource::class => 'Türler'],
            [NewsletterResource::class => 'Bültenler', SubscriberResource::class => 'Üyeler'],
        ])->first(fn (array $pair) => isset($pair[static::getResource()]));

        return collect($tabs)->map(fn (string $name, string $resource) => NavigationItem::make($name)->icon($resource::getNavigationIcon())->url($resource::getUrl())
            ->isActiveWhen(fn () => static::getResource() === $resource))->values()->all();
    }

    public static function getSubNavigationPosition(): SubNavigationPosition
    {
        return SubNavigationPosition::Top;
    }
}
