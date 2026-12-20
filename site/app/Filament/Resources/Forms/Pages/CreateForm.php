<?php

namespace App\Filament\Resources\Forms\Pages;

use App\Filament\Resources\Forms\FormResource;
use Filament\Resources\Pages\CreateRecord;

class CreateForm extends CreateRecord
{
    protected static string $resource = FormResource::class;

    protected static ?string $title = 'Form ekle';

    protected static bool $canCreateAnother = false;

    protected function getRedirectUrl(): string
    {
        return FormResource::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
