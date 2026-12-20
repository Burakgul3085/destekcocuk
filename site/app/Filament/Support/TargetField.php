<?php

namespace App\Filament\Support;

use App\Support\Links;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;

/** "Nereye gitsin?" alanı: sitedeki bir yer ya da elle yazılan adres */
class TargetField
{
    /** @return array{0: Select, 1: TextInput} */
    public static function make(string $label = 'Nereye gitsin?', bool $required = true, string $in = ''): array
    {
        return [
            Select::make("{$in}target")->label($label)->options(fn () => Links::options())->searchable()->live()->required($required)->placeholder('Seçin')
                ->helperText('Seçilen yer yayından kalkarsa bağlantı sitede kendiliğinden gizlenir.')
                ->rule(fn () => fn (string $attribute, $value, $fail) => blank($value) || $value === 'adres' || Links::name((string) $value) !== null ?: $fail('Seçilen yer silinmiş. Başka bir yer seçin.')),
            TextInput::make("{$in}url")->label('Adres')->visible(fn (Get $get) => $get("{$in}target") === 'adres')->required()->maxLength(500)->regex(Links::URL_PATTERN)
                ->validationMessages(['regex' => 'Adres https:// ya da / ile başlamalı.'])->placeholder('https://...'),
        ];
    }
}
