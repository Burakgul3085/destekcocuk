<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum TranslationStatus: string implements HasColor, HasLabel
{
    case Done = 'hazir';
    case Waiting = 'sirada';
    case Review = 'kontrol';
    case Missing = 'eksik';
    case Failed = 'hata';

    public function getLabel(): string
    {
        return match ($this) {
            self::Done => 'Hazır',
            self::Waiting => 'Çevrilecek',
            self::Review => 'Kontrol edin',
            self::Missing => 'Elle yazın',
            self::Failed => 'Çevrilemedi',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Done => 'success',
            self::Waiting => 'gray',
            self::Failed => 'danger',
            default => 'warning',
        };
    }
}
