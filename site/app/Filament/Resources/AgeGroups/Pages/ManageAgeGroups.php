<?php

namespace App\Filament\Resources\AgeGroups\Pages;

use App\Filament\Resources\AgeGroups\AgeGroupResource;
use App\Filament\Support\AgesAndGenres;
use App\Filament\Support\ManagePage;

class ManageAgeGroups extends ManagePage
{
    use AgesAndGenres;

    protected static string $resource = AgeGroupResource::class;
}
