<?php

namespace App\Support;

/** Sitede ve panelde kullanılan küçük çizgi ikonlar. Hepsi elle yazıldı; dış dosya ya da yazı tipi yüklenmez. */
class Icons
{
    private const PATHS = [
        'instagram' => '<rect x="2.5" y="2.5" width="19" height="19" rx="5.5"/><circle cx="12" cy="12" r="4.2"/><path d="M17.4 6.6h.01"/>',
        'youtube' => '<path d="M2.6 16.8a24 24 0 0 1 0-9.6 2 2 0 0 1 1.4-1.4 50 50 0 0 1 16 0 2 2 0 0 1 1.4 1.4 24 24 0 0 1 0 9.6 2 2 0 0 1-1.4 1.4 50 50 0 0 1-16 0 2 2 0 0 1-1.4-1.4z"/><path d="m10 15 5-3-5-3z"/>',
        'facebook' => '<path d="M17.5 2.5h-3a5 5 0 0 0-5 5v3h-3v4h3v7h4v-7h3l1-4h-4v-3a1 1 0 0 1 1-1h3z"/>',
        'x' => '<path d="M4 3.5h4.6l11.4 17h-4.6z"/><path d="M19.6 3.5 13.4 10.6M4.4 20.5l6.2-7.1"/>',
        'tiktok' => '<path d="M14.5 3v11.8a3.8 3.8 0 1 1-3.8-3.8"/><path d="M14.5 3a5.2 5.2 0 0 0 5 4.6"/>',
        'linkedin' => '<rect x="2.5" y="2.5" width="19" height="19" rx="4"/><path d="M7.5 10.5v6M7.5 7.4v.01M11.5 16.5v-6M11.5 13a2.6 2.6 0 0 1 5.2 0v3.5"/>',
        'pinterest' => '<circle cx="12" cy="12" r="9.5"/><path d="M11.2 9.2 8.8 21M9.6 14.6c.6.6 1.5.9 2.4.9 2.6 0 4.4-2 4.4-4.6 0-2.7-2-4.4-4.6-4.4C9 6.5 7.2 8.3 7.2 10.6c0 .9.3 1.6.8 2"/>',
        'spotify' => '<circle cx="12" cy="12" r="9.5"/><path d="M7.2 9.6c3.4-1 6.9-.7 9.9.9M7.7 12.8c2.8-.7 5.5-.4 7.9.8M8.3 15.8c2-.4 4-.2 5.8.6"/>',
        'telefon' => '<path d="M21 16.6v2.9a2 2 0 0 1-2.2 2A19.8 19.8 0 0 1 2.5 5.2 2 2 0 0 1 4.5 3h2.9a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8.4 10.7a16 16 0 0 0 4.9 4.9l1.2-1.2a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/>',
        'eposta' => '<rect x="2.5" y="4.5" width="19" height="15" rx="3"/><path d="m3.5 7 8.5 6 8.5-6"/>',
        'whatsapp' => '<path d="M12 3a9 9 0 0 0-7.7 13.6L3 21l4.5-1.2A9 9 0 1 0 12 3z"/><path d="M8.7 8.2c-.6 2.8 3.6 7.2 6.6 6.8 1-.2 1.5-1 1.3-1.8l-1.9-.9-1 1c-1.3-.5-2.3-1.6-2.8-2.8l1-1-.8-1.9c-.9-.3-2 .1-2.4.6z"/>',
        'takvim' => '<rect x="3.5" y="5" width="17" height="15.5" rx="3"/><path d="M3.5 10h17M8 2.8V7M16 2.8V7"/>',
        'saat' => '<circle cx="12" cy="12" r="9.5"/><path d="M12 6.5V12l3.5 2"/>',
        'konum' => '<path d="M12 21.5s-7-6.1-7-11.5a7 7 0 0 1 14 0c0 5.4-7 11.5-7 11.5z"/><circle cx="12" cy="10" r="2.6"/>',
        'kod' => '<path d="m8 7-5 5 5 5M16 7l5 5-5 5M13.5 4l-3 16"/>',
        'ara' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m20 20-4.8-4.8"/>',
        'kamyon' => '<path d="M2.5 6.5h11v10h-11zM13.5 10h4l4 3.5v3h-8zM7 16.5a2 2 0 1 0 0 4 2 2 0 1 0 0-4M17 16.5a2 2 0 1 0 0 4 2 2 0 1 0 0-4"/>',
        'yazici' => '<path d="M7 9V3h10v6M7 17H4.5a1.5 1.5 0 0 1-1.5-1.5V10.5A1.5 1.5 0 0 1 4.5 9h15a1.5 1.5 0 0 1 1.5 1.5v5a1.5 1.5 0 0 1-1.5 1.5H17M7 14h10v7H7z"/>',
        'asagi' => '<path d="m6 9.5 6 6 6-6"/>',
        'kopya' => '<rect x="8.5" y="8.5" width="12" height="12.5" rx="2.5"/><path d="M15.5 5.5v-.5A2 2 0 0 0 13.5 3H5.5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h.5"/>',
        'dunya' => '<circle cx="12" cy="12" r="9.5"/><path d="M2.5 12h19M12 2.5c2.6 2.7 3.9 5.9 3.9 9.5s-1.3 6.8-3.9 9.5c-2.6-2.7-3.9-5.9-3.9-9.5S9.4 5.2 12 2.5z"/>',
        'megafon' => '<path d="M3 10v4a1.5 1.5 0 0 0 1.5 1.5H8L18.5 20V4L8 8.5H4.5A1.5 1.5 0 0 0 3 10z"/><path d="M8.5 15.5 10 21h2.5l-1.2-4.3M21.5 10.2v3.6"/>',
        'sohbet' => '<path d="M21 11.5a8 8 0 0 1-8.2 7.8 9 9 0 0 1-3.3-.6L3.5 20.5l1.7-4.7A7.4 7.4 0 0 1 4.5 11.5a8 8 0 0 1 8.3-7.8A8 8 0 0 1 21 11.5z"/><path d="M9 11.6h.01M12.8 11.6h.01M16.6 11.6h.01"/>',
        'tamam' => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'kitap' => '<path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/><path d="M8.5 7h7"/>',
        'kisi' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 21a7.5 7.5 0 0 1 15 0"/>',
        'seri' => '<rect x="3" y="4" width="4.5" height="16" rx="1"/><rect x="9.5" y="4" width="4.5" height="16" rx="1"/><path d="m16.5 5.2 3.6-.9 3 15.6-3.6.9z"/>',
        'set' => '<path d="M3.5 8.5 12 4l8.5 4.5L12 13z"/><path d="m3.5 12.5 8.5 4.5 8.5-4.5M3.5 16.5 12 21l8.5-4.5"/>',
        'yas' => '<circle cx="12" cy="12" r="9.5"/><path d="M8.5 14.5s1.2 1.8 3.5 1.8 3.5-1.8 3.5-1.8M9 9.5h.01M15 9.5h.01"/>',
        'tur' => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><path d="M7.5 7.5h.01"/>',
        'blog' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'boya' => '<path d="M12 3a9 9 0 0 0 0 18c1.600 0 2.200-1.100 1.700-2.400-.6-1.600.3-3 2-3h2.200A3.100 3.100 0 0 0 21 12.500C21 7.200 17 3 12 3z"/><path d="M7.500 12.500h.01M9.200 8.200h.01M14 7.300h.01M17.300 10.300h.01"/>',
        'sayfa' => '<path d="M14 2.5H6.5a2 2 0 0 0-2 2v15a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2V8z"/><path d="M14 2.5V8h5.5M8.5 13h7M8.5 17h5"/>',
        'kategori' => '<rect x="3" y="3" width="7.5" height="7.5" rx="1.5"/><rect x="13.5" y="3" width="7.5" height="7.5" rx="1.5"/><rect x="3" y="13.5" width="7.5" height="7.5" rx="1.5"/><rect x="13.5" y="13.5" width="7.5" height="7.5" rx="1.5"/>',
        'ileri' => '<path d="m9 5.500 6.500 6.500L9 18.500"/>',
        'ok' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'ordek' => '<path d="M18.4 6.1 21.4 7a.6.6 0 0 1 0 1.1l-3 1.1"/><path d="M10.9 9.6C10 5.4 12.2 3 14.9 3a3.9 3.9 0 0 1 2.7 6.8c1.9 1.2 2.9 3 2.9 5 0 3.6-3 6.2-7 6.2h-3.3C5.7 21 3 17.5 2.5 11.7c2.9 2 6 1.3 8.4-2.1z"/><path d="M15.3 6.7h.01"/>',
        'agac' => '<path d="M12 2.5 6.8 9.3h2.7L4.5 16.5h15l-5-7.2h2.7zM12 16.5v5"/>',
        'dalga' => '<path d="M2 7.5c2.2-2.7 4.4-2.7 6.7 0s4.4 2.7 6.6 0 4.5-2.7 6.7 0M2 13c2.2-2.7 4.4-2.7 6.7 0s4.4 2.7 6.6 0 4.5-2.7 6.7 0M2 18.5c2.2-2.7 4.4-2.7 6.7 0s4.4 2.7 6.6 0 4.5-2.7 6.7 0"/>',
        'yildiz' => '<path d="m12 2.8 2.8 5.8 6.4.9-4.6 4.5 1.1 6.4L12 17.4l-5.7 3 1.1-6.4L2.8 9.5l6.4-.9z"/>',
        'ay' => '<path d="M20.5 14.3A8.8 8.8 0 1 1 9.7 3.5a7 7 0 0 0 10.8 10.8z"/>',
        'gunes' => '<circle cx="12" cy="12" r="4.3"/><path d="M12 2v2.2M12 19.8V22M2 12h2.2M19.8 12H22M4.9 4.9l1.6 1.6M17.5 17.5l1.6 1.6M19.1 4.9l-1.6 1.6M6.5 17.5l-1.6 1.6"/>',
        'kalp' => '<path d="M12 20.5S3 15.3 3 9a4.9 4.9 0 0 1 9-2.7A4.9 4.9 0 0 1 21 9c0 6.3-9 11.5-9 11.5z"/>',
        'dondur' => '<path d="M3.5 12a8.5 8.5 0 0 1 14.6-5.9L21 9M21 3.5V9h-5.5M20.5 12a8.5 8.5 0 0 1-14.6 5.9L3 15M3 20.5V15h5.5"/>',
        'kapat' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'ses' => '<path d="M11 5 6.2 9H3v6h3.2L11 19z"/><path class="dalga" d="M15 9.2a4 4 0 0 1 0 5.6M17.8 6.4a8 8 0 0 1 0 11.2"/><path class="sus" d="m15.5 9.5 5 5M20.5 9.5l-5 5"/>',
        'buyutec' => '<circle cx="10.5" cy="10.5" r="6.8"/><path d="m15.6 15.6 5 5M10.5 7.8v5.4M7.8 10.5h5.4"/>',
        'buyut' => '<path d="M9 3.5H3.5V9M15 3.5h5.5V9M9 20.5H3.5V15M15 20.5h5.5V15"/>',
        'suzgec' => '<path d="M4 7h9M19 7h1M4 17h1M11 17h9"/><circle cx="16" cy="7" r="2.6"/><circle cx="8" cy="17" r="2.6"/>',
        'barkod' => '<path d="M4 5v14M7.5 5v14M11 5v14M14 5v14M17 5v14M20.5 5v14"/>',
        'disari' => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 4 19V7.5A1.5 1.5 0 0 1 5.5 6H10"/>',
    ];

    public static function svg(string $name, string $class = ''): string
    {
        $paths = self::PATHS[$name] ?? '';

        return '<svg'.($class ? ' class="'.e($class).'"' : '').' viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'.$paths.'</svg>';
    }

    /** Panelde seçim listesi için: ikon ve adı yan yana */
    public static function label(string $name, string $text): string
    {
        return '<span style="display:inline-flex;align-items:center;gap:.55rem">'.str_replace('<svg', '<svg width="18" height="18"', self::svg($name)).e($text).'</span>';
    }
}
