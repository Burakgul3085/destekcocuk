<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CommentStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Onay bekliyor', self::Approved => 'Sitede', self::Rejected => 'Reddedildi',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning', self::Approved => 'success', self::Rejected => 'gray',
        };
    }
}
