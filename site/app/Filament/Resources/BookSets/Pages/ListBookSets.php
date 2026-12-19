<?php

namespace App\Filament\Resources\BookSets\Pages;

use App\Filament\Resources\BookSets\BookSetResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBookSets extends ListRecords
{
    protected static string $resource = BookSetResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Set ekle')];
    }
}
