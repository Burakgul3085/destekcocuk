<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum NewsletterStatus: string implements HasColor, HasLabel
{
    case Draft = 'taslak';
    case Sending = 'gidiyor';
    case Paused = 'durdu';
    case Sent = 'gitti';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => 'Taslak', self::Sending => 'Gönderiliyor', self::Paused => 'Durduruldu', self::Sent => 'Gönderildi',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray', self::Sending => 'info', self::Paused => 'warning', self::Sent => 'success',
        };
    }
}
