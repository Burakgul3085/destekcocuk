<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use Filament\Resources\Pages\EditRecord;

class EditPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->activityTitle();
    }

    protected function getHeaderActions(): array
    {
        return [PostResource::openAction(), PostResource::deleteAction()];
    }
}
