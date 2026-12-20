@php
    use App\Support\Theme;
    $tones = Theme::tones($post->cover?->color);
    $url = lroute('posts.show', $post->slug);
    $share = ['WhatsApp' => 'https://wa.me/?text='.rawurlencode($post->label().' '.$url), 'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($url), 'X' => 'https://x.com/intent/post?text='.rawurlencode($post->label()).'&url='.rawurlencode($url)];
    $excerpt = $post->localized('excerpt');
@endphp
<x-site :title="$post->label()" :description="$post->summary()" :image="$post->cover?->url(960)" class="yazisayfa" :index="! $draft" :seo="$post" type="article" :schema="[App\Support\Seo::post($post), App\Support\Seo::breadcrumbs(array_filter([t('menu.posts') => lroute('posts.index'), $post->category?->label() => $post->category ? lroute('posts.category', $post->category->slug) : null, $post->label() => $url]))]" :style="Theme::toneCss($tones)">
    @if ($draft)<p class="taslak">{{ t('blog.taslak') }}</p>@endif
    <div class="okumacubugu" aria-hidden="true"><span></span></div>
    <article class="yazisi">
        <header>
            <div class="yazisus" aria-hidden="true">
                <img class="ys-bulut1" src="/gorsel/sahne/bulut1.webp" alt="" width="640" height="265">
                <img class="ys-bulut2" src="/gorsel/sahne/bulut2.webp" alt="" width="640" height="265">
                <img class="ys-kus" src="/gorsel/sahne/kus.webp" alt="" width="300" height="220">
                <img class="ys-yildiz1" src="/gorsel/sahne/yildiz.webp" alt="" width="160" height="160">
                <img class="ys-yildiz2" src="/gorsel/sahne/yildiz.webp" alt="" width="160" height="160">
            </div>
            <nav class="yol" aria-label="{{ t('blog.yol') }}"><a href="{{ lroute('posts.index') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H6M11 6l-6 6 6 6" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>{{ t('menu.posts') }}</a>@if ($post->category)<a href="{{ lroute('posts.category', $post->category->slug) }}">{{ $post->category->label() }}</a>@endif</nav>
            <h1 lang="{{ filled($post->title[app()->getLocale()] ?? null) ? app()->getLocale() : 'tr' }}">{{ $post->label() }}</h1>
            @if ($excerpt)<p class="yazialt">{{ $excerpt }}</p>@endif
            <p class="kunyesi">
                @if ($post->author)<span class="yazar"><span class="harf" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($post->author), 0, 1)) }}</span>{{ $post->author }}</span>@endif
                @if ($post->published_at)<span><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15" rx="3" fill="none" stroke="currentColor" stroke-width="2"/><path d="M3.5 10h17M8 3v4M16 3v4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('j F Y') }}</time></span>@endif
                <span><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 7.5V12l3 2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>{{ str_replace(':sayi', $post->minutes(), t('blog.dakika')) }}</span>
            </p>
        </header>
        @if ($post->cover)
            <figure class="yazikapak"><img src="{{ $post->cover->url(1600) }}" @if ($post->cover->sizes) srcset="{{ collect($post->cover->sizes)->keys()->map(fn ($w) => $post->cover->url($w)." {$w}w")->join(', ') }}" sizes="(max-width:1100px) 92vw, 1040px" @endif alt="{{ $post->cover->localized('alt') }}" width="{{ $post->cover->width }}" height="{{ $post->cover->height }}" fetchpriority="high"></figure>
        @endif
        <x-govde :blocks="$blocks"/>
        <div class="yazison">
            @unless ($draft)<div class="paylas">
                <p>{{ t('blog.paylas') }}</p>
                <div>
                    @foreach ($share as $name => $link)<a href="{{ $link }}" target="_blank" rel="noopener noreferrer" class="paylasdugme">{{ $name }}</a>@endforeach
                    <button type="button" class="paylasdugme kopyala" data-adres="{{ $url }}" data-tamam="{{ t('blog.kopyalandi') }}" aria-live="polite">{{ t('blog.kopyala') }}</button>
                </div>
            </div>@endunless
            <a class="geri" href="{{ lroute('posts.index') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H6M11 6l-6 6 6 6" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>{{ t('blog.tumu') }}</a>
        </div>
    </article>
    @if (! $draft)<x-yorumlar :subject="$post"/>@endif
    @if ($others->isNotEmpty())
        <section class="diger"><h2>{{ t('blog.diger') }}</h2><div class="ykartlar">@foreach ($others as $other)<x-yazi-karti :post="$other"/>@endforeach</div></section>
    @endif
</x-site>
