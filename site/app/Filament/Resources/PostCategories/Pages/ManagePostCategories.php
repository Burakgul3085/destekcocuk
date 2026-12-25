<?php

namespace App\Filament\Resources\PostCategories\Pages;

use App\Filament\Resources\PostCategories\PostCategoryResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Support\ManagePage;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

class ManagePostCategories extends ManagePage
{
    protected static string $resource = PostCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('posts')->label('Yazılara dön')->icon(Heroicon::OutlinedArrowLeft)->color('gray')->url(PostResource::getUrl()),
            ...parent::getHeaderActions(),
        ];
    }

    /** @return array<string, string> */
    public function getBreadcrumbs(): array
    {
        return [PostResource::getUrl() => 'Blog yazıları', PostCategoryResource::getUrl() => 'Kategoriler'];
    }
}
