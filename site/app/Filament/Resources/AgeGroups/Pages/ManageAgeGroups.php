<?php

namespace App\Filament\Resources\AgeGroups\Pages;

use App\Filament\Resources\AgeGroups\AgeGroupResource;
use App\Filament\Support\ManagePage;
use App\Filament\Support\SharesScreen;

class ManageAgeGroups extends ManagePage
{
    use SharesScreen;

    protected static string $resource = AgeGroupResource::class;
}
