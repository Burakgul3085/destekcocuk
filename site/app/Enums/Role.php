<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum Role: string implements HasColor, HasLabel
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';

    public function getLabel(): string
    {
        return $this === self::SuperAdmin ? 'Süper yönetici' : 'Yönetici';
    }

    public function getColor(): string
    {
        return $this === self::SuperAdmin ? 'warning' : 'gray';
    }
}
