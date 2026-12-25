<?php

namespace App\Filament\Resources\AgeGroups;

use App\Filament\Resources\Genres\GenreResource;
use App\Filament\Support\TaxonomyResource;
use App\Models\AgeGroup;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class AgeGroupResource extends TaxonomyResource
{
    protected static ?string $model = AgeGroup::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCake;

    protected static ?int $navigationSort = 6;

    protected static ?string $modelLabel = 'yaş grubu';

    protected static ?string $pluralModelLabel = 'Yaş grupları';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $navigationLabel = 'Yaş grupları ve türler';

    protected static ?string $slug = 'yas-gruplari';

    /** Türler sekmesindeyken de menüde bu satır seçili görünür */
    public static function getNavigationItemActiveRoutePattern(): array
    {
        return [parent::getNavigationItemActiveRoutePattern(), GenreResource::getNavigationItemActiveRoutePattern()];
    }

    protected static function path(): string
    {
        return '/kitaplar?yas=';
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageAgeGroups::route('/')];
    }
}
