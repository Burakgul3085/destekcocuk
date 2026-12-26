<?php

namespace App\Filament\Resources\Colourings\Pages;

use App\Filament\Resources\Colourings\ColouringResource;
use App\Models\Colouring;
use App\Support\ColouringStore;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class CreateColouring extends CreateRecord
{
    protected static string $resource = ColouringResource::class;

    protected static ?string $title = 'Boyama resmi ekle';

    protected static bool $canCreateAnother = false;

    protected function handleRecordCreation(array $data): Model
    {
        return ColouringStore::save(new Colouring(Arr::except($data, ['cizgi', 'renkli'])), $data['cizgi']->getRealPath(), ($data['renkli'] ?? null)?->getRealPath());
    }

    /** Çizgide açık yer kalmış olabilirse yönetici resmi işaretli görsün */
    protected function getRedirectUrl(): string
    {
        return $this->getRecord()->gaps ? ColouringResource::getUrl('edit', ['record' => $this->getRecord()]) : ColouringResource::getUrl();
    }
}
