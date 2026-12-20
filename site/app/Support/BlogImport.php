<?php

namespace App\Support;

use App\Models\Media;
use App\Models\Post;
use App\Models\PostCategory;
use Carbon\CarbonImmutable;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Grubun eski WordPress bloglarındaki bir yazıyı taslak olarak siteye alır: başlık, özet, tarih, kapak, metin ve görseller.
 * Yalnız grubun kendi sitelerinden okur; yazı yayınlanmadan önce panelde gözden geçirilir.
 */
class BlogImport
{
    public const HOSTS = ['destekdukkan.com', 'destekmedyagrubu.com'];

    /** @var list<string> aktarım sırasında indirilemeyen görseller */
    public array $warnings = [];

    /** @var list<int> bu aktarımda yeni eklenen görseller; aktarım yarıda kalırsa silinir */
    private array $added = [];

    public static function allowed(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)
            && collect(self::HOSTS)->contains(fn ($h) => $host === $h || str_ends_with($host, ".{$h}"));
    }

    public function import(string $url): Post
    {
        $url = trim($url);
        if (! self::allowed($url)) {
            throw new RuntimeException('Yalnız '.implode(' ve ', self::HOSTS).' adresleri aktarılabilir.');
        }
        $data = $this->find($url);
        if ($old = Post::withTrashed()->where('source', $data['link'])->first()) {
            throw new RuntimeException("Bu yazı daha önce aktarılmış: “{$old->activityTitle()}”.");
        }

        if ($this->plain($data['title']['rendered'] ?? '') === '') {
            throw new RuntimeException('Yazının başlığı okunamadı.');
        }
        try {
            return $this->create($data);
        } catch (Throwable $e) {
            Media::whereKey($this->added)->get()->each->forceDelete();

            throw $e instanceof RuntimeException ? $e : new RuntimeException('Yazı aktarılırken bir sorun çıktı. Yeniden deneyin; olmazsa elle ekleyin.', previous: $e);
        }
    }

    private function create(array $data): Post
    {
        $title = $this->plain($data['title']['rendered'] ?? '');
        $cover = $this->image($data['_embedded']['wp:featuredmedia'][0]['source_url'] ?? null, $title);
        $category = collect($data['_embedded']['wp:term'][0] ?? [])->pluck('name')->map(fn ($n) => $this->plain($n))
            ->map(fn ($n) => PostCategory::all()->first(fn ($c) => Str::lower($c->name['tr'] ?? '') === Str::lower($n)))->filter()->first();
        // WordPress'in kendiliğinden kestiği özet alınmaz (yarım cümle olur); site özeti yazının başından kendisi çıkarır
        $excerpt = $this->plain($data['excerpt']['rendered'] ?? '');
        $excerpt = preg_match('/(\[(…|\.\.\.)\]|…|\.\.\.|Devamı.*)$/u', $excerpt) ? '' : Str::limit($excerpt, 297);

        return Post::create([
            'title' => ['tr' => Str::limit($title, 200, '')],
            'slug' => Post::freeSlug(Str::slug(rawurldecode((string) ($data['slug'] ?? '')), '-', 'tr') ?: $title),
            'excerpt' => ['tr' => $excerpt ?: null],
            'body' => $this->blocks((string) ($data['content']['rendered'] ?? ''), $data['link']),
            'cover_id' => $cover,
            'post_category_id' => $category?->id,
            'author' => Str::limit($this->plain($data['_embedded']['author'][0]['name'] ?? ''), 120, '') ?: null,
            'published_at' => isset($data['date_gmt']) ? CarbonImmutable::parse($data['date_gmt'], 'UTC')->setTimezone(config('app.timezone')) : now(),
            'is_published' => false,
            'comments_open' => true,
            'source' => $data['link'],
        ]);
    }

    /** WordPress'in kendi veri adresinden yazıyı bulur. Blog alt klasördeyse (destekdukkan.com/blog) oradan da dener. */
    private function find(string $url): array
    {
        $parts = parse_url($url);
        $segments = array_values(array_filter(explode('/', $parts['path'] ?? '')));
        $slug = end($segments) ?: '';
        if ($slug === '' || ! preg_match('/^[\p{L}\p{N}%_\-]+$/u', $slug)) {
            throw new RuntimeException('Adreste yazının adı bulunamadı. Yazının kendi sayfasının adresini yapıştırın.');
        }
        $base = 'https://'.strtolower($parts['host']);
        $roots = [];
        for ($i = count($segments) - 1; $i >= 0; $i--) {
            $roots[] = '/'.implode('/', array_slice($segments, 0, $i));
        }

        foreach (array_unique(array_map(fn ($r) => rtrim($r, '/'), $roots)) as $root) {
            try {
                $response = $this->client()->get("{$base}{$root}/wp-json/wp/v2/posts", ['slug' => rawurldecode($slug), '_embed' => 'wp:featuredmedia,wp:term,author']);
            } catch (Throwable) {
                throw new RuntimeException('Siteye ulaşılamadı. İnternet bağlantısını kontrol edip yeniden deneyin.');
            }
            $list = $response->successful() ? $response->json() : null;
            if (is_array($list) && isset($list[0]['link']) && self::allowed($list[0]['link'])) {
                return $list[0];
            }
        }

        throw new RuntimeException('Bu adreste yazı bulunamadı. Yazının kendi sayfasının adresini yapıştırdığınızdan emin olun.');
    }

    /** WordPress içeriği → sitenin bölümleri: metinler birleşir, her görsel ayrı bölüm olur */
    private function blocks(string $html, string $link): array
    {
        $doc = new DOMDocument;
        @$doc->loadHTML('<?xml encoding="UTF-8"><html><head><meta charset="utf-8"></head><body><div id="kok">'.$html.'</div></body></html>', LIBXML_NONET | LIBXML_NOERROR);
        $root = (new DOMXPath($doc))->query('//*[@id="kok"]')->item(0);
        $blocks = [];
        $text = '';
        $flush = function () use (&$text, &$blocks) {
            $clean = trim(preg_replace('~<p>(\s|&nbsp;|\x{00A0}|<br\s*/?>)*</p>~u', '', Blocks::clean($text)));
            if (trim(strip_tags($clean, '<hr>')) !== '') {
                $blocks[] = ['type' => 'metin', 'data' => ['metin' => ['tr' => $clean]]];
            }
            $text = '';
        };
        $walk = function (DOMNode $node) use (&$walk, &$text, &$blocks, $flush, $doc) {
            foreach (iterator_to_array($node->childNodes) as $child) {
                if (! $child instanceof DOMElement) {
                    $text .= $child->nodeType === XML_TEXT_NODE && trim($child->textContent) !== '' ? '<p>'.e(trim($child->textContent)).'</p>' : '';

                    continue;
                }
                $tag = strtolower($child->tagName);
                if (in_array($tag, ['script', 'style', 'iframe', 'noscript', 'form', 'figcaption', 'svg', 'button'], true)) {
                    continue;
                }
                if ($tag === 'img') {
                    $flush();
                    $caption = $this->caption($child);
                    if ($media = $this->image($this->source($child), $this->plain($child->getAttribute('alt')) ?: (string) $caption)) {
                        $blocks[] = ['type' => 'gorsel', 'data' => ['media_id' => $media, 'yazi' => ['tr' => $caption ? Str::limit($caption, 200, '') : null], 'genis' => false]];
                    }

                    continue;
                }
                $hasImage = $child->getElementsByTagName('img')->length > 0;
                if (! $hasImage && in_array($tag, ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'blockquote', 'hr', 'table', 'pre'], true)) {
                    $out = $doc->saveHTML($child);
                    $text .= match ($tag) {
                        'h1' => '<h2>'.$this->inner($child).'</h2>',
                        'h5', 'h6' => '<h4>'.$this->inner($child).'</h4>',
                        'pre' => '<p>'.nl2br(e($child->textContent)).'</p>',
                        default => $out,
                    };

                    continue;
                }
                $walk($child);
            }
        };
        $walk($root);
        $flush();

        return $blocks;
    }

    private function inner(DOMElement $el): string
    {
        return collect(iterator_to_array($el->childNodes))->map(fn ($n) => $el->ownerDocument->saveHTML($n))->join('');
    }

    private function caption(DOMElement $img): ?string
    {
        for ($n = $img->parentNode; $n instanceof DOMElement; $n = $n->parentNode) {
            if (strtolower($n->tagName) === 'figure') {
                $cap = $n->getElementsByTagName('figcaption')->item(0);

                return $cap ? ($this->plain($cap->textContent) ?: null) : null;
            }
        }

        return null;
    }

    /** srcset'teki en büyük boy; yoksa src */
    private function source(DOMElement $img): ?string
    {
        $best = [$img->getAttribute('data-src') ?: $img->getAttribute('src'), 0];
        foreach (explode(',', $img->getAttribute('srcset')) as $item) {
            if (preg_match('/^\s*(\S+)\s+(\d+)w\s*$/', $item, $m) && (int) $m[2] > $best[1]) {
                $best = [$m[1], (int) $m[2]];
            }
        }

        return $best[0] ?: null;
    }

    /** Görseli indirip Görseller'e ekler; indirilemezse yazı yine aktarılır, uyarı verilir */
    private function image(?string $url, string $alt): ?int
    {
        if (! $url) {
            return null;
        }
        $url = html_entity_decode($url);
        $tmp = tempnam(sys_get_temp_dir(), 'blog');
        try {
            if (! self::allowed($url)) {
                throw new RuntimeException('izin yok');
            }
            $response = $this->client()->withOptions(['sink' => $tmp])->timeout(60)->get($url);
            if (! $response->successful() || filesize($tmp) > MediaStore::MAX_MB * 1024 * 1024) {
                throw new RuntimeException('indirilemedi');
            }
            $media = MediaStore::store($tmp, rawurldecode(basename((string) parse_url($url, PHP_URL_PATH))));
            if ($media->wasRecentlyCreated) {
                $this->added[] = $media->id;
            }
            if ($alt !== '' && blank($media->alt['tr'] ?? null)) {
                $media->update(['alt' => ['tr' => Str::limit($alt, 250, '')]]);
            }

            return $media->id;
        } catch (Throwable) {
            $this->warnings[] = basename((string) parse_url($url, PHP_URL_PATH));

            return null;
        } finally {
            @unlink($tmp);
        }
    }

    private function client(): PendingRequest
    {
        // Başka bir siteye yönlendirme izlenmez
        return Http::timeout(20)->connectTimeout(8)->withUserAgent('DestekCocuk-BlogAktarimi/1.0')->withOptions(['allow_redirects' => [
            'max' => 3, 'protocols' => ['https', 'http'],
            'on_redirect' => function ($request, $response, $uri) {
                if (! self::allowed((string) $uri)) {
                    throw new RuntimeException('Başka siteye yönlendirme');
                }
            },
        ]]);
    }

    private function plain(string $html): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }
}
