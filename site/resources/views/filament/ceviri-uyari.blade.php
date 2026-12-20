<x-filament::callout icon="heroicon-o-language" color="warning" style="margin-bottom:1.5rem">
    <x-slot name="heading">{{ $state->status === App\Enums\TranslationStatus::Review ? 'İngilizcesini kontrol edin' : 'İngilizcesi eksik' }}</x-slot>
    <x-slot name="description">{{ $state->note }} @if ($state->status === App\Enums\TranslationStatus::Review) Düzeltip kaydedin; doğruysa <a href="{{ App\Filament\Pages\Translations::getUrl() }}" style="text-decoration:underline">Çeviriler</a> ekranından “İngilizcesi doğru” deyin. @else O zamana kadar İngilizce sitede Türkçesi görünür. @endif</x-slot>
</x-filament::callout>
