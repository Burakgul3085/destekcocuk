<?php

namespace App\Filament\Resources\Genres\Pages;

use App\Filament\Resources\Genres\GenreResource;
use App\Filament\Support\ManagePage;
use App\Filament\Support\SharesScreen;

class ManageGenres extends ManagePage
{
    use SharesScreen;

    protected static string $resource = GenreResource::class;
}
