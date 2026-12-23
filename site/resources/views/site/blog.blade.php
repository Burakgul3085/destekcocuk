@php
    use App\Support\Theme;
    $title = $current ? $current->label() : t('menu.posts');
    $first = $posts->onFirstPage() ? $posts->first() : null; // ilk sayfanın en yeni yazısı köşkün tezgâhında durur
    $rest = ($first ? $posts->getCollection()->slice(1) : $posts->getCollection())->values();

    // Askı sıraları: her sıra kaç yazı olursa olsun baştan sona dolar, her sırada bir dergi enine büyüktür
    $rows = [];
    for ($left = $rest; $left->isNotEmpty(); $left = $left->slice($take)->values()) {
        $take = $left->count() % 3 === 1 && $left->count() > 1 ? 2 : min(3, $left->count());
        $wide = [1 => 0, 2 => count($rows) % 2 ? 0 : 1, 3 => [0, 2, 1][count($rows) % 3]][$take];
        $shares = collect(range(0, $take - 1))->map(fn ($i) => $i === $wide ? ($take === 2 ? 2.3 : 2) : 1);
        $sum = $shares->sum();
        $rows[] = $left->take($take)->map(function ($post, $i) use ($shares, $sum, $wide) {
            $at = ($shares->take($i)->sum() + $shares[$i] / 2) / $sum; // ipin o noktadaki sarkması kadar aşağıda asılır

            return ['post' => $post, 'genis' => $i === $wide, 'pay' => $shares[$i], 'sark' => round(4 * $at * (1 - $at), 3)];
        });
    }
    $hanging = $rest->take(4)->map(fn ($p) => ['ad' => $p->label(), 'adres' => lroute('posts.show', $p->slug), 'resim' => $p->cover?->url(480), 'ton' => Theme::tones($p->cover?->color)[2], 'serit' => $p->category?->tone()]);
@endphp
<x-site :title="$title" :description="t('blog.aciklama')" class="blogsayfa" script="resources/js/blog.js">
    <header @class(['koskust', 'kosksuz' => ! $first && $posts->isNotEmpty()])>
        <div class="koskgok" aria-hidden="true">
            <img class="kg-ay" src="/gorsel/sahne/ay.webp" alt="" width="520" height="520">
            <img class="kg-bulut1" src="/gorsel/sahne/gecebulut.webp" alt="" width="640" height="265">
            <img class="kg-bulut2" src="/gorsel/sahne/gecebulut.webp" alt="" width="640" height="265">
            <img class="kg-kasaba1" src="/gorsel/sahne/kasaba1.webp" alt="" width="1100" height="978">
            <img class="kg-kasaba2" src="/gorsel/sahne/kasaba2.webp" alt="" width="1100" height="978">
        </div>
        <div class="koskyazi">
            @if ($current)<p class="ustetiket"><a href="{{ lroute('posts.index') }}">{{ t('menu.posts') }}</a></p>@endif
            <h1>{{ $title }}</h1>
            <p class="blogalt">{{ t('blog.alt') }}</p>
        </div>
        @if ($first || $posts->isEmpty())
            <div class="kosk" data-kosk="{{ json_encode(['tabela' => t('blog.tabela'), 'dergiler' => $hanging], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">
                <canvas aria-hidden="true"></canvas>
                <div class="koskyer" aria-hidden="true"><img src="/gorsel/sahne/kosk.webp" alt="" width="1104" height="828" fetchpriority="high"><b class="ktabela">{{ t('blog.tabela') }}</b></div>
                @if ($first)
                    <x-dergi :post="$first" :acilir="true" :lazy="false" class="tezgah"/>
                @else
                    <div class="dergi tezgah blogbos"><div class="dkapak"><img src="/gorsel/ordek.webp" alt="" width="520" height="440"><p>{{ t('blog.bos') }}</p></div></div>
                @endif
            </div>
        @endif
        @if ($categories->count() > 1)
            <nav class="ayraclar" aria-label="{{ t('blog.kategoriler') }}">
                <a href="{{ lroute('posts.index') }}" @if (! $current) aria-current="page" @endif style="--rk:var(--ana)">{{ t('liste.hepsi') }}<span>{{ $total }}</span></a>
                @foreach ($categories as $c)<a href="{{ lroute('posts.category', $c->slug) }}" @if ($current?->is($c)) aria-current="page" @endif style="--rk:{{ $c->tone() }}">{{ $c->label() }}<span>{{ $c->posts_count }}</span></a>@endforeach
            </nav>
        @endif
    </header>
    <section @class(['bloglist', 'bosliste' => ! $rows]) aria-label="{{ $title }}">
        @if ($rows)
            <div class="askilar">
                @foreach ($rows as $row)
                    <div @class(['aski', 'tek' => $row->count() === 1, 'iki' => $row->count() === 2])>
                        <svg class="ip" viewBox="0 0 1000 40" preserveAspectRatio="none" aria-hidden="true"><path d="M0 3Q500 71 1000 3" vector-effect="non-scaling-stroke"/></svg>
                        @foreach ($row as $i => $item)<x-dergi :post="$item['post']" :genis="$item['genis']" :lazy="! $loop->parent->first || (bool) $first" style="--pay:{{ $item['pay'] }};--sark:{{ $item['sark'] }}"/>@endforeach
                    </div>
                @endforeach
            </div>
        @endif
        <x-sayfalama :paginator="$posts"/>
    </section>
</x-site>
