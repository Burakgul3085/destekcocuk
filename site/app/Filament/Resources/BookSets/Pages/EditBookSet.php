<?php

namespace App\Filament\Resources\BookSets\Pages;

use App\Filament\Resources\BookSets\BookSetResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditBookSet extends EditRecord
{
    protected static string $resource = BookSetResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->name;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('open')->label('Sitede gör')->color('gray')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->visible(fn () => $this->getRecord()->is_published)
                ->url(fn () => lroute('sets.show', $this->getRecord()->slug, 'tr'), shouldOpenInNewTab: true),
            DeleteAction::make()->modalHeading(fn () => "“{$this->getRecord()->name}” silinsin mi?")->modalDescription('İçindeki kitaplar silinmez. Set çöp kutusuna taşınır, 30 gün içinde geri yüklenebilir.'),
        ];
    }
}
