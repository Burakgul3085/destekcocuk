<?php

namespace App\Filament\Resources\Genres;

use App\Filament\Support\TaxonomyResource;
use App\Models\Genre;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class GenreResource extends TaxonomyResource
{
    protected static ?string $model = Genre::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    /** Menüde ayrı yeri yok: "Yaş grupları ve türler" ekranının ikinci sekmesi */
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $modelLabel = 'tür';

    protected static ?string $pluralModelLabel = 'türler';

    protected static ?string $navigationLabel = 'Türler';

    protected static ?string $slug = 'turler';

    protected static function path(): string
    {
        return '/kitaplar?tur=';
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageGenres::route('/')];
    }
}
