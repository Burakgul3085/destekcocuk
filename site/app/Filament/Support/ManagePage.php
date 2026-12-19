<?php

namespace App\Filament\Support;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

/** Ekleme ve düzenlemenin pencerede yapıldığı kısa listeler */
abstract class ManagePage extends ManageRecords
{
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label(str(static::getResource()::getModelLabel())->ucfirst()->append(' ekle')->toString())->createAnother(false)];
    }
}
