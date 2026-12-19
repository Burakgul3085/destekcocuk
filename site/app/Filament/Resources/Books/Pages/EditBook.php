<?php

namespace App\Filament\Resources\Books\Pages;

use App\Filament\Resources\Books\BookResource;
use App\Models\Edition;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditBook extends EditRecord
{
    protected static string $resource = BookResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static ?string $navigationLabel = 'Bilgiler';

    public function getTitle(): string
    {
        return $this->getRecord()->title;
    }

    public function getSubheading(): ?string
    {
        $missing = $this->getRecord()->editions()->get()->filter->missing()->map(fn (Edition $e) => $e->languageLabel('tr').' baskıda '.implode(', ', $e->missing()));

        return $missing->isEmpty() ? null : 'Eksikler: '.$missing->join('; ').'.';
    }

    protected function getHeaderActions(): array
    {
        return [
            BookResource::openAction(),
            DeleteAction::make()->modalHeading(fn () => "“{$this->getRecord()->title}” silinsin mi?")->modalDescription('Kitap bütün baskılarıyla çöp kutusuna taşınır, 30 gün içinde geri yüklenebilir.'),
        ];
    }
}
