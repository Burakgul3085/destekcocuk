<?php

namespace App\Support;

use App\Models\Form;
use App\Models\Media;
use App\Models\Page;

/** İletişim bilgileri. Girilmeyen bilgi sitede hiç görünmez. */
class Contact
{
    public static function form(string $setting): ?Form
    {
        $id = (int) Settings::get($setting);

        return $id ? Form::open()->find($id) : null;
    }

    /** @return array{adresler: list<array<string, mixed>>, telefonlar: list<array<string, string>>, epostalar: list<array<string, string>>, saatler: string, whatsapp: ?string} */
    public static function info(): array
    {
        $name = fn (array $row) => FormFields::text($row['ad'] ?? null);

        return [
            'adresler' => collect(Settings::get('contact.addresses'))->filter(fn ($a) => filled($a['adres'] ?? null))->map(fn ($a) => [
                'ad' => $name($a), 'adres' => $a['adres'],
                'harita' => ($a['harita'] ?? null) ?: 'https://www.google.com/maps/search/?api=1&query='.rawurlencode(self::place($a)),
                'gom' => 'https://www.google.com/maps?q='.rawurlencode(self::place($a)).'&output=embed&hl='.app()->getLocale(),
                'yol' => 'https://www.google.com/maps/dir/?api=1&destination='.rawurlencode(self::place($a)),
                'gorsel' => ($a['media_id'] ?? null) ? Media::find($a['media_id']) : null,
            ])->values()->all(),
            'telefonlar' => collect(Settings::get('contact.phones'))->filter(fn ($p) => filled($p['no'] ?? null))->map(fn ($p) => ['ad' => $name($p), 'no' => $p['no'], 'adres' => 'tel:'.self::dial($p['no'])])->values()->all(),
            'epostalar' => collect(Settings::get('contact.emails'))->filter(fn ($e) => filled($e['adres'] ?? null))->map(fn ($e) => ['ad' => $name($e), 'adres' => $e['adres']])->values()->all(),
            'saatler' => Hours::text() ?: Settings::text('contact.hours'),
            'whatsapp' => ($no = self::dial((string) Settings::get('contact.whatsapp'))) ? 'https://wa.me/'.ltrim($no, '+') : null,
        ];
    }

    /** Haritada aranacak yer: panelde ayrıca yazılmadıysa adresin kendisi */
    private static function place(array $address): string
    {
        return preg_replace('/\s+/u', ' ', trim(($address['konum'] ?? null) ?: $address['adres']));
    }

    /** İletişim sayfasında Google haritası gösterilsin mi (ziyaretçi tıklayınca yüklenir) */
    public static function showMap(): bool
    {
        return (bool) Settings::get('contact.map');
    }

    /** 0212 252 22 42 → +902122522242 */
    public static function dial(string $number): string
    {
        $digits = preg_replace('/\D/', '', $number);

        return match (true) {
            $digits === '' => '',
            str_starts_with(trim($number), '+') => "+{$digits}",
            str_starts_with($digits, '00') => '+'.substr($digits, 2),
            strlen($digits) === 11 && $digits[0] === '0' => "+9{$digits}",
            strlen($digits) === 10 => "+90{$digits}",
            strlen($digits) === 12 && str_starts_with($digits, '90') => "+{$digits}",
            default => $digits,
        };
    }

    public static function hasPage(): bool
    {
        return self::form('contact.form') || collect(self::info())->contains(fn ($v) => filled($v));
    }

    public static function hasBulkPage(): bool
    {
        return self::form('bulk.form') !== null;
    }

    /** Aydınlatma metni sayfası yayındaysa adresi */
    public static function privacyUrl(): ?string
    {
        $page = ($id = (int) Settings::get('contact.privacy')) ? Page::published()->find($id) : null;

        return $page ? lroute('pages.show', $page->slug) : null;
    }
}
