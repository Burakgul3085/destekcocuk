<?php

namespace App\Filament\Resources\ActivityLogs\Pages;

use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use Filament\Resources\Pages\ListRecords;

class ListActivityLogs extends ListRecords
{
    protected static string $resource = ActivityLogResource::class;

    protected ?string $subheading = 'Panelde kim, ne zaman, neyi değiştirdi. Bu kayıtlar değiştirilemez ve silinemez.';
}
