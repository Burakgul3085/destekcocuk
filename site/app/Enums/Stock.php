<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum Stock: string implements HasColor, HasLabel
{
    case InStock = 'in_stock';
    case Preorder = 'preorder';
    case SoldOut = 'sold_out';

    public function getLabel(): string
    {
        return match ($this) {
            self::InStock => 'Satışta',
            self::Preorder => 'Ön siparişte',
            self::SoldOut => 'Tükendi',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::InStock => 'success',
            self::Preorder => 'warning',
            self::SoldOut => 'danger',
        };
    }

    /** Sitedeki adres çubuğunda: ?durum=satista */
    public function slug(): string
    {
        return match ($this) {
            self::InStock => 'satista',
            self::Preorder => 'on-siparis',
            self::SoldOut => 'tukendi',
        };
    }
}
