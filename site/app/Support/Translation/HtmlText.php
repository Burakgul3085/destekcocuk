<?php

namespace App\Support\Translation;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Biçimli yazının (blog gövdesi gibi) çevrilmesi. Cümle, içindeki kalın yazı ya da bağlantı yüzünden bölünmeden çevrilir;
 * sonra kalın yazı ve bağlantı, çevirideki karşılıklarının üstüne yeniden konur.
 */
class HtmlText
{
    private const INLINE = ['a', 'b', 'strong', 'i', 'em', 'u', 's', 'sub', 'sup', 'span', 'code'];

    public static function isHtml(string $text): bool
    {
        return (bool) preg_match('~</(p|h[1-6]|ul|ol|li|table|blockquote|div)>~i', $text);
    }

    /** @return list<string> Çevrilmesi gereken düz yazılar */
    public static function texts(string $html): array
    {
        $texts = [];
        self::runs(self::parse($html)[1], function (array $run) use (&$texts) {
            $texts[] = self::text($run);
            if (count($run) > 1) {
                foreach ($run as $node) {
                    $texts[] = self::text([$node]);
                }
            }
        });

        return array_values(array_unique(array_filter($texts, fn ($t) => preg_match('/\p{L}/u', $t))));
    }

    /** @param array<string, ?string> $map yazı => çevirisi @return string|null Bir yazının çevirisi yoksa null */
    public static function fill(string $html, array $map): ?string
    {
        [$doc, $root] = self::parse($html);
        $ok = true;
        $find = function (string $text) use ($map, &$ok) {
            if (! preg_match('/\p{L}/u', $text)) {
                return $text;
            }
            $ok = $ok && isset($map[$text]);

            return $map[$text] ?? '';
        };
        self::runs($root, fn (array $run) => self::replace($doc, $run, $find));

        return $ok ? trim(implode('', array_map(fn (DOMNode $n) => $doc->saveHTML($n), iterator_to_array($root->childNodes)))) : null;
    }

    /** @param list<DOMNode> $run */
    private static function replace(DOMDocument $doc, array $run, callable $find): void
    {
        $parent = $run[0]->parentNode;
        $whole = $find(self::text($run));

        if (count($run) === 1) {
            self::write($run[0], self::padded($run[0], $whole));

            return;
        }

        // Biçimli parçalar çevrilmiş cümlenin içinde aranır
        $places = [];
        $taken = 0;
        foreach ($run as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }
            $needle = trim($find(self::text([$node])), " \t\n.,;:!?");
            $at = $needle === '' ? false : mb_stripos($whole, $needle, $taken);
            if ($at === false) {
                if ($node->nodeName !== 'a') {
                    continue;
                }
                // Bağlantı kaybolmasın: cümle parça parça çevrilir
                foreach ($run as $part) {
                    self::write($part, self::padded($part, $find(self::text([$part]))));
                }

                return;
            }
            $places[] = [$node, $at, mb_strlen($needle)];
            $taken = $at + mb_strlen($needle);
        }

        $new = [];
        $cursor = 0;
        foreach ($places as [$node, $at, $length]) {
            $new[] = $doc->createTextNode(mb_substr($whole, $cursor, $at - $cursor));
            $copy = $node->cloneNode(true);
            self::write($copy, mb_substr($whole, $at, $length));
            $new[] = $copy;
            $cursor = $at + $length;
        }
        $new[] = $doc->createTextNode(mb_substr($whole, $cursor));
        foreach ($new as $node) {
            $parent->insertBefore($node, $run[0]);
        }
        foreach ($run as $node) {
            $parent->removeChild($node);
        }
    }

    /** Yazıyı en içteki biçime yazar: <a><strong>x</strong></a> yapısı korunur */
    private static function write(DOMNode $node, string $text): void
    {
        while ($node instanceof DOMElement && $node->childNodes->length === 1 && $node->firstChild instanceof DOMElement) {
            $node = $node->firstChild;
        }
        if ($node instanceof DOMText) {
            $node->data = $text;
        } else {
            $node->textContent = $text;
        }
    }

    /** Parçanın başındaki ve sonundaki boşluk korunur */
    private static function padded(DOMNode $node, string $text): string
    {
        preg_match('/^(\s*).*?(\s*)$/su', $node->textContent, $m);

        return ($m[1] ?? '').$text.($m[2] ?? '');
    }

    /** @param list<DOMNode> $run */
    private static function text(array $run): string
    {
        return trim(preg_replace('/[\s\x{A0}]+/u', ' ', implode('', array_map(fn (DOMNode $n) => $n->textContent, $run))));
    }

    /** Yan yana duran yazı parçalarını (satır sonuna ya da yeni paragrafa kadar) birlikte verir */
    private static function runs(DOMNode $parent, callable $each): void
    {
        $run = [];
        $flush = function () use (&$run, $each) {
            if ($run && self::text($run) !== '') {
                $each($run);
            }
            $run = [];
        };
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node instanceof DOMText || ($node instanceof DOMElement && in_array($node->nodeName, self::INLINE, true))) {
                $run[] = $node;

                continue;
            }
            $flush();
            if ($node->hasChildNodes()) {
                self::runs($node, $each);
            }
        }
        $flush();
    }

    /** @return array{0: DOMDocument, 1: DOMElement} */
    private static function parse(string $html): array
    {
        $doc = new DOMDocument;
        $old = libxml_use_internal_errors(true);
        $doc->loadHTML('<!doctype html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="kok">'.$html.'</div></body></html>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($old);

        return [$doc, $doc->getElementById('kok')];
    }
}
