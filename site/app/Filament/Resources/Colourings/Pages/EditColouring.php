<?php

namespace App\Filament\Resources\Colourings\Pages;

use App\Filament\Resources\Colourings\ColouringResource;
use App\Support\ColouringStore;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class EditColouring extends EditRecord
{
    protected static string $resource = ColouringResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->activityTitle();
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return ColouringStore::save($record->fill(Arr::except($data, ['cizgi', 'renkli'])), ($data['cizgi'] ?? null)?->getRealPath(), ($data['renkli'] ?? null)?->getRealPath());
    }

    /** Yeni dosya yerine geçince sayfa yenilenir: kutular boşalır, üstteki resim ve işaretler güncellenir */
    protected function getRedirectUrl(): ?string
    {
        return array_filter([$this->data['cizgi'] ?? null, $this->data['renkli'] ?? null]) ? ColouringResource::getUrl('edit', ['record' => $this->getRecord()]) : null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('open')->label('Sitede gör')->color('gray')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->visible(fn () => $this->getRecord()->is_published)
                ->url(fn () => lroute('colouring.show', $this->getRecord()->slug, 'tr'), shouldOpenInNewTab: true),
            DeleteAction::make()->modalHeading(fn () => "“{$this->getRecord()->activityTitle()}” silinsin mi?")->modalDescription('Resim siteden kalkar ve çöp kutusuna taşınır, 30 gün içinde geri yüklenebilir.'),
        ];
    }
}
