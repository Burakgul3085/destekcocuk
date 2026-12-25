<?php

namespace App\Support;

use App\Models\Page;
use Illuminate\Support\Collection;

/** Paneldeki "Site ve şirket bilgileri" ekranının Şirket sekmesi. Yasal metinlerdeki [Şirket unvanı] gibi yerler, sayfa gösterilirken buradan dolar; metnin kendisi değişmez. */
class Company
{
    /** Ayar => [Türkçe metindeki yeri, İngilizce metindeki yeri] */
    public const PLACES = [
        'company.name' => ['[Şirket unvanı]', '[Company name]'],
        'company.mersis' => ['[MERSİS numarası]', '[MERSIS number]'],
        'company.address' => ['[Şirketin tebligat adresi]', '[Company address for formal notices]'],
        'company.kep' => ['[KEP adresi]', '[KEP address]'],
        'company.email' => ['[Başvuru e-posta adresi]', '[E-mail address for requests]'],
        'company.host' => ['[Sunucu hizmeti sağlayıcısı ve sunucunun bulunduğu ülke]', '[Hosting provider and country of the server]'],
        'company.mailer' => ['[E-posta hizmeti sağlayıcısı ve ülkesi]', '[E-mail provider and country]'],
        'company.retention' => ['[Sunucu kayıtlarının ve yedeklerin saklama süresi]', '[Retention period for server logs and backups]'],
    ];

    /** Girilmiş bilgileri yerine koyar; girilmemiş olanın yeri olduğu gibi kalır */
    public static function fill(string $text, bool $html = false): string
    {
        $values = [];
        foreach (self::PLACES as $key => $places) {
            $value = Settings::get($key);
            foreach (['tr', 'en'] as $i => $locale) {
                $filled = trim((string) (is_array($value) ? (($value[$locale] ?? null) ?: ($value['tr'] ?? '')) : $value));
                if ($filled !== '') {
                    $values[$places[$i]] = $html ? e($filled) : $filled;
                }
            }
        }

        return $values ? strtr($text, $values) : $text;
    }

    /** @return Collection<int, Page> Bu bilginin geçtiği yayındaki yasal sayfalar (sayfalar eldeyse $in ile verilir) */
    public static function pages(string $key, ?Collection $in = null): Collection
    {
        return ($in ?? Legal::live())->filter(fn (Page $page) => self::has($page, $key))->values();
    }

    /** Yasal sayfalarda yeri olup da girilmemiş bilgi var mı? */
    public static function missing(): bool
    {
        $empty = array_filter(array_keys(self::PLACES), fn ($key) => blank(is_array($value = Settings::get($key)) ? ($value['tr'] ?? null) : $value));

        return Legal::live()->contains(fn (Page $page) => collect($empty)->contains(fn ($key) => self::has($page, $key)));
    }

    private static function has(Page $page, string $key): bool
    {
        $text = Blocks::plain($page->body, 'tr').Blocks::plain($page->body, 'en').implode(' ', array_filter((array) $page->summary));

        return str_contains($text, self::PLACES[$key][0]) || str_contains($text, self::PLACES[$key][1]);
    }
}
