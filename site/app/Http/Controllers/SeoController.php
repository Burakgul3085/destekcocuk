<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookSet;
use App\Models\Colouring;
use App\Models\Media;
use App\Models\Page;
use App\Models\Person;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Series;
use App\Support\Links;
use App\Support\PageCache;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

/** Arama motorları için: site haritası, robots.txt ve blog akışı (RSS) */
class SeoController extends Controller
{
    public function robots(): Response
    {
        $lines = ['User-agent: *'];
        if (! Settings::get('seo.indexing')) {
            $lines[] = 'Disallow: /';
        } else {
            foreach (['/git/', '/en/git/', '/ara', '/en/search', '/sayac'] as $path) {
                $lines[] = "Disallow: {$path}";
            }
            $lines[] = '';
            $lines[] = 'Sitemap: '.url('sitemap.xml');
        }

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /** Tarayıcılar ve arama motorları sayfaya bakmadan /favicon.ico ister: panelde seçilen simgeye gönderilir */
    public function favicon(): RedirectResponse
    {
        $icon = Settings::get('site.favicon') ? Media::find(Settings::get('site.favicon')) : null;

        return redirect($icon?->url(480) ?? asset('ikon.svg'))->header('Cache-Control', 'public, max-age=86400');
    }

    public function sitemap(): Response
    {
        $xml = PageCache::remember('site-haritasi.'.request()->getHost(), function () {
            $out = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'."\n";
            foreach ($this->entries() as [$route, $param, $changed, $image]) {
                $urls = ['tr' => lroute($route, $param, 'tr'), 'en' => lroute($route, $param, 'en')];
                foreach ($urls as $url) {
                    $out .= '<url><loc>'.e($url).'</loc>';
                    foreach ($urls as $lang => $alt) {
                        $out .= '<xhtml:link rel="alternate" hreflang="'.$lang.'" href="'.e($alt).'"/>';
                    }
                    $out .= '<xhtml:link rel="alternate" hreflang="x-default" href="'.e($urls['tr']).'"/>';
                    $out .= $changed ? '<lastmod>'.$changed->toAtomString().'</lastmod>' : '';
                    $out .= $image ? '<image:image><image:loc>'.e(url($image)).'</image:loc></image:image>' : '';
                    $out .= "</url>\n";
                }
            }

            return $out.'</urlset>';
        });

        return response($xml)->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function feed(): Response
    {
        $xml = PageCache::remember('blog-akisi.'.app()->getLocale().'.'.request()->getHost(), function () {
            $posts = Post::published()->latest('published_at')->latest('id')->limit(20)->get();
            $items = $posts->map(fn (Post $p) => '<item><title>'.e($p->label()).'</title><link>'.e(lroute('posts.show', $p->slug)).'</link><guid isPermaLink="true">'.e(lroute('posts.show', $p->slug)).'</guid>'
                .'<pubDate>'.$p->published_at->toRssString().'</pubDate><description>'.e($p->summary(400)).'</description>'.'</item>')->join("\n");

            return '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom"><channel>'
                .'<title>'.e(Settings::get('site.name').' – '.t('menu.posts')).'</title><link>'.e(lroute('posts.index')).'</link><description>'.e(t('blog.aciklama')).'</description>'
                .'<language>'.(app()->getLocale() === 'en' ? 'en' : 'tr').'</language><atom:link href="'.e(lroute('posts.feed')).'" rel="self" type="application/rss+xml"/>'
                ."\n{$items}\n</channel></rss>";
        });

        return response($xml)->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    /** @return list<array{0: string, 1: mixed, 2: ?\DateTimeInterface, 3: ?string}> [sayfa, adres parçası, son değişiklik, görsel] */
    private function entries(): array
    {
        $list = [];
        foreach (array_keys(Links::PAGES) as $page) {
            if (Links::resolve("sayfa:{$page}")) {
                $list[] = [$page, [], null, null];
            }
        }
        foreach (Book::published()->with('visibleEditions.front')->get() as $b) {
            $list[] = ['books.show', $b->slug, $b->updated_at, $b->edition()?->front?->url(960)];
        }
        foreach (Series::published()->get() as $s) {
            $list[] = ['series.show', $s->slug, $s->updated_at, null];
        }
        foreach (BookSet::published()->with('cover')->get() as $s) {
            $list[] = ['sets.show', $s->slug, $s->updated_at, $s->cover?->url(960)];
        }
        foreach (Colouring::published()->get() as $c) {
            $list[] = ['colouring.show', $c->slug, $c->updated_at, $c->url($c->has_sample ? 'kucuk-renkli' : 'kucuk')];
        }
        foreach (Person::listed()->with('photo')->get() as $p) {
            $list[] = ['people.show', $p->slug, $p->updated_at, $p->photo?->url(960)];
        }
        foreach (Post::published()->with('cover')->get() as $p) {
            $list[] = ['posts.show', $p->slug, $p->updated_at, $p->cover?->url(960)];
        }
        foreach (PostCategory::whereHas('posts', fn ($q) => $q->published())->get() as $c) {
            $list[] = ['posts.category', $c->slug, null, null];
        }
        foreach (Page::published()->get() as $p) {
            $list[] = ['pages.show', $p->slug, $p->updated_at, null];
        }

        return $list;
    }
}
