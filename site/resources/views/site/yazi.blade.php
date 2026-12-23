@php
    use App\Support\Icons;
    use App\Support\Theme;
    $tones = Theme::tones($post->cover?->color);
    $url = lroute('posts.show', $post->slug);
    $share = ['WhatsApp' => 'https://wa.me/?text='.rawurlencode($post->label().' '.$url), 'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($url), 'X' => 'https://x.com/intent/post?text='.rawurlencode($post->label()).'&url='.rawurlencode($url)];
    $icons = ['WhatsApp' => 'whatsapp', 'Facebook' => 'facebook', 'X' => 'x'];
    $excerpt = $post->localized('excerpt');
    $books = $blocks->where('tur', 'kitap')->pluck('books')->flatten()->unique('id')->values();
    $language = filled($post->title[app()->getLocale()] ?? null) ? app()->getLocale() : 'tr';
@endphp
<x-site :title="$post->label()" :description="$post->summary()" :image="$post->cover?->url(960)" class="yazisayfa dergisayfa" script="resources/js/blog.js" :index="! $draft" :seo="$post" type="article" :schema="[App\Support\Seo::post($post), App\Support\Seo::breadcrumbs(array_filter([t('menu.posts') => lroute('posts.index'), $post->category?->label() => $post->category ? lroute('posts.category', $post->category->slug) : null, $post->label() => $url]))]" :style="Theme::toneCss($tones)">
    @if ($draft)<p class="taslak">{{ t('blog.taslak') }}</p>@endif
    <div class="okumacubugu" aria-hidden="true"><span></span><svg viewBox="0 0 460 332"><path d="M36 330C8 270-2 200 18 130C50 190 110 200 176 186C140 160 128 120 136 84C150 24 222-2 284 22C340 44 360 100 340 150C330 178 338 186 350 204C380 250 366 300 336 330Z" fill="#FFB900"/><path d="M352 122C376 118 390 104 398 80C420 70 448 80 446 92C440 130 404 152 356 144C348 138 346 128 352 122Z" fill="#FF6B12"/><ellipse cx="296" cy="86" rx="14" ry="19" fill="#141C2B"/><circle cx="300" cy="79" r="5" fill="#fff"/><path class="kanat" d="M110 236C150 302 240 302 272 222C220 240 160 240 110 236Z" fill="#E88F00"/></svg></div>
    <article class="yazisi dergiyazi">
        <header>
            <div class="yayma">
                <div class="ysol">
                    <nav class="yol" aria-label="{{ t('blog.yol') }}"><a href="{{ lroute('posts.index') }}">{!! Icons::svg('ok', 'ters') !!}{{ t('menu.posts') }}</a>@if ($post->category)<a class="ykat" href="{{ lroute('posts.category', $post->category->slug) }}" style="--rk:{{ $post->category->tone() }}">{{ $post->category->label() }}</a>@endif</nav>
                    <h1 @class(['uzun' => mb_strlen($post->label()) > 60]) lang="{{ $language }}">{{ $post->label() }}</h1>
                    @if ($excerpt)<p class="yazialt">{{ $excerpt }}</p>@endif
                    <p class="kunyesi">
                        @if ($post->author)<span class="yazar"><span class="harf" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($post->author), 0, 1)) }}</span>{{ $post->author }}</span>@endif
                        @if ($post->published_at)<span>{!! Icons::svg('takvim') !!}<time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('j F Y') }}</time></span>@endif
                        <span>{!! Icons::svg('saat') !!}{{ str_replace(':sayi', $post->minutes(), t('blog.dakika')) }}</span>
                    </p>
                </div>
                <figure class="ysag">
                    @if ($post->cover)
                        <img src="{{ $post->cover->url(1600) }}" @if ($post->cover->sizes) srcset="{{ collect($post->cover->sizes)->keys()->map(fn ($w) => $post->cover->url($w)." {$w}w")->join(', ') }}, {{ $post->cover->url(1600) }} 1600w" sizes="(max-width:820px) 92vw, 640px" @endif alt="{{ $post->cover->localized('alt') }}" width="{{ $post->cover->width }}" height="{{ $post->cover->height }}" fetchpriority="high">
                    @else
                        <img class="yedek" src="/gorsel/sahne/yigin.webp" alt="" width="640" height="524">
                    @endif
                </figure>
            </div>
        </header>
        <div @class(['yazigovde', 'kitapli' => $books->isNotEmpty(), 'yansiz' => $draft && count($toc) < 2])>
            <aside class="yan">
                @if (count($toc) > 1)
                    <details class="bolumler" open>
                        <summary>{{ t('blog.icindekiler') }}{!! Icons::svg('asagi') !!}</summary>
                        <nav aria-label="{{ t('blog.icindekiler') }}"><ol>@foreach ($toc as $item)<li><a href="#{{ $item['id'] }}">{{ $item['ad'] }}</a></li>@endforeach</ol></nav>
                    </details>
                @endif
                @unless ($draft)<div class="paylas">
                    <p>{{ t('blog.paylas') }}</p>
                    <div>
                        @foreach ($share as $name => $link)<a href="{{ $link }}" target="_blank" rel="noopener noreferrer" class="paylasdugme">{!! Icons::svg($icons[$name]) !!}<span>{{ $name }}</span></a>@endforeach
                        <button type="button" class="paylasdugme kopyala" data-adres="{{ $url }}" data-tamam="{{ t('blog.kopyalandi') }}">{!! Icons::svg('kopya') !!}<span aria-live="polite">{{ t('blog.kopyala') }}</span></button>
                    </div>
                </div>@endunless
            </aside>
            <div class="yaprak">
                <x-govde :blocks="$blocks"/>
                <p class="yaprakson"><a class="geri" href="{{ lroute('posts.index') }}">{!! Icons::svg('ok', 'ters') !!}{{ t('blog.tumu') }}</a></p>
            </div>
            @if ($books->isNotEmpty())
                <aside class="yankitap" aria-labelledby="yankitap-baslik">
                    <h2 id="yankitap-baslik">{{ t('blog.kitaplar') }}</h2>
                    <ul>@foreach ($books->take(3) as $book)<li><a href="{{ lroute('books.show', $book->slug) }}"><span class="ykkapak"><x-kapak :edition="$book->edition()" :title="$book->label()"/></span><span><strong>{{ $book->label() }}</strong><x-fiyat :product="$book->edition()"/></span></a></li>@endforeach</ul>
                </aside>
            @endif
        </div>
    </article>
    @if (! $draft)<x-yorumlar :subject="$post" :mektup="true"/>@endif
    @if ($next)
        <section class="siradaki" aria-labelledby="siradaki-baslik">
            <h2 id="siradaki-baslik">{{ t('blog.diger') }}</h2>
            <div @class(['aski', 'tek' => $others->isEmpty(), 'iki' => $others->count() === 1])>
                <svg class="ip" viewBox="0 0 1000 40" preserveAspectRatio="none" aria-hidden="true"><path d="M0 3Q500 71 1000 3" vector-effect="non-scaling-stroke"/></svg>
                <x-dergi :post="$next" :genis="true" level="h3" :etiket="t('blog.siradaki')" :dugme="true" style="--pay:{{ $others->count() === 1 ? 2.3 : 2 }};--sark:{{ [0, .84, .75][$others->count()] ?: 1 }}"/>
                @foreach ($others as $i => $other)<x-dergi :post="$other" level="h3" style="--pay:1;--sark:{{ $others->count() === 1 ? .51 : [.94, .44][$i] }}"/>@endforeach
            </div>
        </section>
    @endif
</x-site>
