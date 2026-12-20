<?php

namespace App\Filament\Support;

use App\Support\Translation\Translator;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;

/** "Google'da görünüşü" bölümü: boş bırakılırsa sayfanın kendi başlığı ve tanıtımı kullanılır */
class SeoFields
{
    public static function make(bool $description = true): Section
    {
        return Section::make('Google’da görünüşü')->description('İsteğe bağlı. Boş bırakırsanız sayfanın kendi başlığı ve tanıtımı kullanılır.')
            ->collapsible()->collapsed()->columns(2)->columnSpanFull()->schema([
                TextInput::make('seo.title.tr')->label('Arama sonucundaki başlık')->maxLength(70)->helperText('60 harfi geçmezse Google kesmez.'),
                TextInput::make('seo.title.en')->label('Arama sonucundaki başlık (İngilizce)')->maxLength(Translator::limit(70))->helperText(Translator::HINT),
                ...$description ? [
                    Textarea::make('seo.description.tr')->label('Arama sonucundaki açıklama')->rows(2)->maxLength(170)->helperText('Başlığın altında görünen bir iki cümle.'),
                    Textarea::make('seo.description.en')->label('Arama sonucundaki açıklama (İngilizce)')->rows(2)->maxLength(Translator::limit(170)),
                ] : [],
            ]);
    }
}
