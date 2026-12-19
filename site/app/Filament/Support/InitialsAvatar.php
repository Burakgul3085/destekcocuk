<?php

namespace App\Filament\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/** Baş harfli simgeyi kendimiz çizeriz; varsayılan sağlayıcı yönetici adlarını dış bir siteye gönderiyor. */
class InitialsAvatar implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $letters = collect(preg_split('/\s+/u', trim((string) $record->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(strtr(mb_substr($w, 0, 1), ['i' => 'İ', 'ı' => 'I'])))->implode('');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 80"><rect width="80" height="80" fill="#135871"/><text x="40" y="51" font-family="sans-serif" font-size="30" font-weight="700" text-anchor="middle" fill="#fff">'.e($letters).'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
