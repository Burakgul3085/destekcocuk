<?php

namespace App\Filament\Resources\Redirects\Pages;

use App\Filament\Resources\Redirects\RedirectResource;
use App\Filament\Support\ManagePage;

class ManageRedirects extends ManagePage
{
    protected static string $resource = RedirectResource::class;

    public function getSubheading(): string
    {
        return 'Eski adrese gelen ziyaretçi ve Google, yeni adrese gönderilir. Böylece paylaşılmış bağlantılar bozulmaz.';
    }
}
