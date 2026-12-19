<?php

namespace App\Filament\Resources\Books\Pages;

use App\Filament\Resources\Books\BookResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBook extends CreateRecord
{
    protected static string $resource = BookResource::class;

    protected static ?string $title = 'Kitap ekle';

    protected static bool $canCreateAnother = false;

    protected function getRedirectUrl(): string
    {
        return BookResource::getUrl('pages', ['record' => $this->getRecord()]);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Kitap kaydedildi. Şimdi sayfalarını ekleyebilirsiniz.';
    }
}
