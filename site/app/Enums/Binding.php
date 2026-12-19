<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Cilt türü: hem künyede görünür hem 3D kitabın biçimini belirler. */
enum Binding: string implements HasLabel
{
    case Paperback = 'paperback';
    case Hardcover = 'hardcover';
    case Board = 'board';

    public function getLabel(): string
    {
        return match ($this) {
            self::Paperback => 'Karton kapak',
            self::Hardcover => 'Sert kapak',
            self::Board => 'Kalın karton sayfa',
        };
    }
}
