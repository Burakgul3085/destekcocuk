<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum SubmissionStatus: string implements HasColor, HasLabel
{
    case Fresh = 'yeni';
    case Read = 'okundu';
    case Answered = 'cevaplandi';
    case Spam = 'istenmeyen';

    public function getLabel(): string
    {
        return match ($this) {
            self::Fresh => 'Yeni', self::Read => 'Okundu', self::Answered => 'Cevaplandı', self::Spam => 'İstenmeyen',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Fresh => 'warning', self::Read => 'info', self::Answered => 'success', self::Spam => 'gray',
        };
    }
}
