<?php

namespace App\Filament\Resources\BookSets\Pages;

use App\Filament\Resources\BookSets\BookSetResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBookSet extends CreateRecord
{
    protected static string $resource = BookSetResource::class;

    protected static ?string $title = 'Set ekle';

    protected static bool $canCreateAnother = false;

    protected function getRedirectUrl(): string
    {
        return BookSetResource::getUrl();
    }
}
