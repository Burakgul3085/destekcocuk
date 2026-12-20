<?php

namespace App\Filament\Resources\Forms\Pages;

use App\Filament\Resources\Forms\FormResource;
use Filament\Resources\Pages\EditRecord;

class EditForm extends EditRecord
{
    protected static string $resource = FormResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->activityTitle();
    }

    protected function getHeaderActions(): array
    {
        return [FormResource::testAction(), FormResource::deleteAction()];
    }

    /** Yeni soruların kimliği kaydederken verilir; ekran onları bilmezse ikinci kayıtta yeniden üretilir */
    protected function afterSave(): void
    {
        $this->fillForm();
    }
}
