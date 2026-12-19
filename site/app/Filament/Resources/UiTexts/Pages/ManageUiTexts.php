<?php

namespace App\Filament\Resources\UiTexts\Pages;

use App\Filament\Resources\UiTexts\UiTextResource;
use Filament\Resources\Pages\ManageRecords;

class ManageUiTexts extends ManageRecords
{
    protected static string $resource = UiTextResource::class;

    protected ?string $subheading = 'Sitedeki başlık, düğme ve uyarılar. Kalın görünenler sizin değiştirdikleriniz.';
}
