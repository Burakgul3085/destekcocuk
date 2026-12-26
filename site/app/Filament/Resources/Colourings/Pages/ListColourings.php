<?php

namespace App\Filament\Resources\Colourings\Pages;

use App\Filament\Resources\Colourings\ColouringResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListColourings extends ListRecords
{
    protected static string $resource = ColouringResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Resim ekle')];
    }
}
