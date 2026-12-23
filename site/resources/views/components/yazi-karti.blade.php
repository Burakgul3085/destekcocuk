{{-- Blog yazısı kartı: kâğıt fotoğraf çerçevesinde kapak, kategori rozeti, başlık, özet, tarih ve okuma süresi.
     featured: yan yana duran büyük "öne çıkan" kart; icons: tarih ve sürenin başında küçük simge --}}
@props(['post', 'lazy' => true, 'level' => 'h3', 'featured' => false, 'icons' => false])
@php($tones = App\Support\Theme::tones($post->cover?->color))
<article @class(['ykart', 'onde' => $featured]) style="--k0:{{ $tones[0] }};--k1:{{ $tones[1] }};--k2:{{ $tones[2] }};--k3:{{ $tones[3] }}">
    <a href="{{ lroute('posts.show', $post->slug) }}">
        <span class="ykartresim">
            @if ($post->cover)
                <img src="{{ $post->cover->url($featured ? 1600 : 960) }}" @if ($post->cover->sizes) srcset="{{ collect($post->cover->sizes)->keys()->map(fn ($w) => $post->cover->url($w)." {$w}w")->join(', ') }}" sizes="{{ $featured ? '(max-width:900px) 92vw, 760px' : '(max-width:700px) 92vw, 420px' }}" @endif alt="" width="{{ $post->cover->width }}" height="{{ $post->cover->height }}" @if ($lazy) loading="lazy" @else fetchpriority="high" @endif>
            @else
                <img class="yedek" src="/gorsel/sahne/yigin.webp" alt="" width="640" height="524" loading="lazy">
            @endif
            @if ($post->category)<span class="rozet">{{ $post->category->label() }}</span>@endif
        </span>
        <span class="ykartgovde">
            <{{ $level }}>{{ $post->label() }}</{{ $level }}>
            <span class="ozet">{{ $post->summary($featured ? 240 : 150) }}</span>
            <span class="ykartalt">
                @if ($post->published_at)<time datetime="{{ $post->published_at->toDateString() }}">@if ($icons){!! App\Support\Icons::svg('takvim') !!}@endif{{ $post->published_at->translatedFormat('j F Y') }}</time>@endif
                <span>@if ($icons){!! App\Support\Icons::svg('saat') !!}@endif{{ str_replace(':sayi', $post->minutes(), t('blog.dakika')) }}</span>
                @if ($featured)<span class="okubuton">{{ t('blog.oku') }}<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg></span>@endif
            </span>
        </span>
    </a>
</article>
