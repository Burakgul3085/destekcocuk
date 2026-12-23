<?php

namespace App\Support;

use App\Models\Book;
use App\Models\Form;
use App\Models\Media;
use Illuminate\Support\Collection;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/** Blog yazısı ve sayfaların gövdesi: panelde alt alta eklenen bölümler (metin, görsel, kitap, alıntı, düğme, form) */
class Blocks
{
    private static ?HtmlSanitizer $sanitizer = null;

    /** @param array<int, array{type: string, data: array<string, mixed>}>|null $blocks @return Collection<int, array<string, mixed>> Sitede çizilecek hâli; içi boş bölümler çıkmaz */
    public static function present(?array $blocks): Collection
    {
        $blocks = collect($blocks)->filter(fn ($b) => is_array($b) && isset($b['type']));
        $data = $blocks->pluck('data');
        $media = Media::findMany($data->pluck('media_id')->filter())->keyBy('id');
        $books = Book::published()->with(Book::CARD)->findMany($data->pluck('books')->flatten()->filter()->unique())->keyBy('id');

        $forms = Form::open()->findMany($data->pluck('form_id')->filter())->keyBy('id');

        return $blocks->map(function (array $block) use ($media, $books, $forms) {
            $d = $block['data'] ?? [];
            $text = fn (string $key) => self::text($d[$key] ?? null);

            return match ($block['type']) {
                'metin' => filled(strip_tags(self::clean($text('metin')), '<hr>')) ? ['tur' => 'metin', 'html' => self::clean($text('metin')), 'dil' => self::language($d['metin'] ?? null)] : null,
                'gorsel' => ($m = $media[$d['media_id'] ?? 0] ?? null) ? ['tur' => 'gorsel', 'media' => $m, 'alt' => $m->localized('alt'), 'yazi' => $text('yazi'), 'genis' => (bool) ($d['genis'] ?? false)] : null,
                'kitap' => ($list = collect($d['books'] ?? [])->map(fn ($id) => $books[$id] ?? null)->filter()->values())->isNotEmpty() ? ['tur' => 'kitap', 'books' => $list] : null,
                'alinti' => filled($text('soz')) ? ['tur' => 'alinti', 'soz' => $text('soz'), 'kim' => $d['kim'] ?? null, 'dil' => self::language($d['soz'] ?? null)] : null,
                'form' => ($form = $forms[$d['form_id'] ?? 0] ?? null) ? ['tur' => 'form', 'form' => $form] : null,
                'dugme' => ($link = Links::resolve($d['target'] ?? null, $d['url'] ?? null)) ? ['tur' => 'dugme', 'link' => $link, 'yazi' => $text('yazi') ?: $link['ad']] : null,
                default => null,
            };
        })->filter()->values();
    }

    /** Arama, özet ve işlem günlüğü için düz yazı */
    public static function plain(?array $blocks, ?string $locale = null, bool $headings = true): string
    {
        $skip = $headings ? '~$^~' : '~<h[2-4][^>]*>.*?</h[2-4]>~su';

        return trim(preg_replace('/\s+/u', ' ', collect($blocks)->map(fn ($b) => match ($b['type'] ?? null) {
            'metin' => html_entity_decode(strip_tags(str_replace('<', ' <', preg_replace($skip, '', self::text($b['data']['metin'] ?? null, $locale)))), ENT_QUOTES | ENT_HTML5),
            'alinti' => self::text($b['data']['soz'] ?? null, $locale),
            default => '',
        })->join(' ')));
    }

    /** Okuma süresi, dakika */
    public static function minutes(?array $blocks): int
    {
        return max(1, (int) ceil(count(preg_split('/\s+/u', self::plain($blocks), -1, PREG_SPLIT_NO_EMPTY)) / 180));
    }

    /** Yalnız yazı biçimleri kalır; kod, stil, gizli çerçeve gibi her şey atılır */
    public static function clean(string $html): string
    {
        self::$sanitizer ??= new HtmlSanitizer(collect(['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'blockquote', 'hr', 'table', 'thead', 'tbody', 'tr'])
            ->reduce(fn (HtmlSanitizerConfig $c, $tag) => $c->allowElement($tag), (new HtmlSanitizerConfig)->withMaxInputLength(300_000))
            ->allowElement('a', ['href'])->allowElement('td', ['colspan', 'rowspan'])->allowElement('th', ['colspan', 'rowspan'])
            ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])->allowRelativeLinks()->forceAttribute('a', 'rel', 'noopener'));

        return self::$sanitizer->sanitize($html);
    }

    private static function text(mixed $value, ?string $locale = null): string
    {
        $value = (array) $value;
        $chosen = $value[$locale ?? app()->getLocale()] ?? null;

        return (string) (filled(strip_tags((string) $chosen)) ? $chosen : ($value['tr'] ?? ''));
    }

    /** Metnin gerçekte hangi dilde göründüğü: İngilizcesi girilmemişse tr */
    private static function language(mixed $value): string
    {
        return filled(strip_tags((string) (((array) $value)[app()->getLocale()] ?? ''))) ? app()->getLocale() : 'tr';
    }
}
