<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum SubscriberStatus: string implements HasColor, HasLabel
{
    case Waiting = 'bekliyor';
    case Active = 'uye';
    case Left = 'cikti';

    public function getLabel(): string
    {
        return match ($this) {
            self::Waiting => 'Onay bekliyor', self::Active => 'Üye', self::Left => 'Çıktı',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Waiting => 'warning', self::Active => 'success', self::Left => 'gray',
        };
    }
}
