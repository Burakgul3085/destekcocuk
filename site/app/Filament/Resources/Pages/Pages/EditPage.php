<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->activityTitle();
    }

    protected function getHeaderActions(): array
    {
        return [PageResource::openAction(), PageResource::deleteAction()];
    }
}
