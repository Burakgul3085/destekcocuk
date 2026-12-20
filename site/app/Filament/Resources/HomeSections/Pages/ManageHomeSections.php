<?php

namespace App\Filament\Resources\HomeSections\Pages;

use App\Filament\Pages\SceneEditor;
use App\Filament\Resources\HomeSections\HomeSectionResource;
use App\Filament\Support\ManagePage;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

class ManageHomeSections extends ManagePage
{
    protected static string $resource = HomeSectionResource::class;

    protected function getHeaderActions(): array
    {
        return [Action::make('sahne')->label('Sahneyi düzenle')->color('gray')->icon(Heroicon::OutlinedSparkles)->url(SceneEditor::getUrl()), ...parent::getHeaderActions()];
    }
}
