<?php

namespace App\Support;

use App\Models\Book;
use App\Models\Form;
use App\Models\Media;
use Closure;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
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
        $books = Book::published()->with(Book::CARD)->findMany($data->pluck('books')->flatten()->merge($data->pluck('parcalar')->flatten(1)->pluck('book_id'))->filter()->unique())->keyBy('id');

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
                'kapakcik', 'adim', 'sayi', 'grup' => Showcase::present($block['type'], $d, $books),
                default => null,
            };
        })->filter()->values();
    }

    /**
     * Blog yazısı: başlıklara bağlantı verilir, kısa maddeli numaralı listeler yan yana kart olsun diye işaretlenir.
     *
     * @param  Collection<int, array<string, mixed>>  $blocks  present() sonucu
     * @return array{0: Collection<int, array<string, mixed>>, 1: list<array{id: string, ad: string}>} [bölümler, içindekiler]
     */
    public static function article(Collection $blocks): array
    {
        $toc = [];
        $blocks = $blocks->map(function (array $block) use (&$toc) {
            if ($block['tur'] === 'metin') {
                $block['html'] = self::edit($block['html'], function (DOMXPath $path) use (&$toc) {
                    self::headings($path, $toc);
                    foreach ($path->query('//ol[not(ancestor::li)]') as $list) {
                        /** @var DOMElement $list */
                        $items = collect(iterator_to_array($path->query('./li', $list)))->map(fn ($li) => mb_strlen(self::line($li)));
                        $list->setAttribute('class', $items->count() > 1 && $items->max() <= 80 && ! $path->query('.//ul|.//ol', $list)->length ? 'kisa' : 'uzun');
                    }
                });
            }

            return $block;
        });

        return [$blocks, $toc];
    }

    /** Temizlenmiş yazıyı DOM üstünde düzenler */
    public static function edit(string $html, Closure $change): string
    {
        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="utf-8"?><div>'.$html.'</div>', LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET | LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        $path = new DOMXPath($dom);
        $change($path);

        return implode('', array_map(fn ($node) => $dom->saveHTML($node), iterator_to_array($path->query('/div')->item(0)?->childNodes ?? [])));
    }

    /** @param list<array{id: string, ad: string}> $toc Başlıklara adres verir, içindekiler listesine ekler */
    public static function headings(DOMXPath $path, array &$toc): void
    {
        foreach ($path->query('//h2') as $heading) {
            /** @var DOMElement $heading */
            if ('' === $name = self::line($heading)) {
                continue;
            }
            $id = $base = 'b-'.(Str::limit(Str::slug($name), 60, '') ?: 'bolum');
            for ($n = 2; in_array($id, array_column($toc, 'id'), true); $n++) {
                $id = "{$base}-{$n}";
            }
            $heading->setAttribute('id', $id);
            $toc[] = ['id' => $id, 'ad' => $name];
        }
    }

    /** Bir etiketin içindeki yazı, tek satır */
    public static function line(?\DOMNode $node): string
    {
        return trim((string) preg_replace('/[\s\x{00a0}]+/u', ' ', (string) $node?->textContent));
    }

    /** Arama, özet ve işlem günlüğü için düz yazı */
    public static function plain(?array $blocks, ?string $locale = null, bool $headings = true): string
    {
        $skip = $headings ? '~$^~' : '~<h[2-4][^>]*>.*?</h[2-4]>~su';

        return trim(preg_replace('/\s+/u', ' ', collect($blocks)->map(fn ($b) => match ($b['type'] ?? null) {
            'metin' => html_entity_decode(strip_tags(str_replace('<', ' <', preg_replace($skip, '', self::text($b['data']['metin'] ?? null, $locale)))), ENT_QUOTES | ENT_HTML5),
            'alinti' => self::text($b['data']['soz'] ?? null, $locale),
            'kapakcik', 'adim', 'sayi', 'grup' => Showcase::plain($b['data'] ?? [], $locale),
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

    /** İstenen dildeki yazı; girilmemişse Türkçesi */
    public static function text(mixed $value, ?string $locale = null): string
    {
        $value = (array) $value;
        $chosen = $value[$locale ?? app()->getLocale()] ?? null;

        return (string) (filled(strip_tags((string) $chosen)) ? $chosen : ($value['tr'] ?? ''));
    }

    /** Metnin gerçekte hangi dilde göründüğü: İngilizcesi girilmemişse tr */
    public static function language(mixed $value): string
    {
        return filled(strip_tags((string) (((array) $value)[app()->getLocale()] ?? ''))) ? app()->getLocale() : 'tr';
    }
}
