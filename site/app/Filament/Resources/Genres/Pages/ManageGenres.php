<?php

namespace App\Filament\Resources\Genres\Pages;

use App\Filament\Resources\Genres\GenreResource;
use App\Filament\Support\AgesAndGenres;
use App\Filament\Support\ManagePage;

class ManageGenres extends ManagePage
{
    use AgesAndGenres;

    protected static string $resource = GenreResource::class;
}
