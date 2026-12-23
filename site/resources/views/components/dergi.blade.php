{{-- Blog yazısı, dergi kapağı gibi: resim, kategori şeridi, tarih ve süre, altta başlık.
     acilir: kapağı aralanan dergi (köşkün tezgâhı); genis: enine büyük kapak, özetiyle; dikey olanlarda özet üstüne gelince açılır --}}
@props(['post', 'genis' => false, 'acilir' => false, 'lazy' => true, 'level' => 'h2', 'etiket' => null, 'dugme' => false])
@php
    $tones = App\Support\Theme::tones($post->cover?->color);
    $language = filled($post->title[app()->getLocale()] ?? null) ? app()->getLocale() : 'tr';
    $summary = $post->summary($genis ? 220 : 150);
@endphp
<article {{ $attributes->class(['dergi', 'genis' => $genis, 'acilir' => $acilir])->merge(['style' => "--k0:{$tones[0]};--k1:{$tones[1]};--k2:{$tones[2]};--k4:{$tones[4]};--rk:".($post->category?->tone() ?? 'var(--ana)')]) }}>
    <a href="{{ lroute('posts.show', $post->slug) }}">
        @if ($acilir)
            <div class="dic"><p>{{ $summary }}</p><span class="okubuton">{{ t('blog.oku') }}{!! App\Support\Icons::svg('ok') !!}</span></div>
            <div class="darka" aria-hidden="true"></div>
        @endif
        <div class="dkapak">
            @if ($post->cover)
                <img src="{{ $post->cover->url(960) }}" @if ($post->cover->sizes) srcset="{{ collect($post->cover->sizes)->keys()->map(fn ($w) => $post->cover->url($w)." {$w}w")->join(', ') }}" sizes="{{ $genis ? '(max-width:700px) 90vw, 800px' : '(max-width:700px) 90vw, 480px' }}" @endif alt="" width="{{ $post->cover->width }}" height="{{ $post->cover->height }}" @if ($lazy) loading="lazy" @else fetchpriority="high" @endif>
            @else
                <img class="yedek" src="/gorsel/sahne/yigin.webp" alt="" width="640" height="524" @if ($lazy) loading="lazy" @endif>
            @endif
            <p class="dkunye">@if ($post->published_at)<time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('j F Y') }}</time>@endif<span>{{ str_replace(':sayi', $post->minutes(), t('blog.dakika')) }}</span></p>
            @if ($post->category)<p class="dserit">{{ $post->category->label() }}</p>@endif
            <div class="dbaslik">
                <svg viewBox="0 0 400 40" preserveAspectRatio="none" aria-hidden="true"><path d="M0 26C52 6 98 4 150 16s98 18 146 4 74-16 104-6v28H0z" opacity=".45"/><path d="M0 34C60 14 112 16 168 26s98 10 142-2 66-10 90-4v22H0z"/></svg>
                @if ($etiket)<p class="detiket">{{ $etiket }}</p>@endif
                <{{ $level }} lang="{{ $language }}">{{ $post->label() }}</{{ $level }}>
                @if (! $acilir)<div class="dozet"><p>{{ $summary }}</p></div>@endif
                @if ($dugme)<span class="okubuton">{{ t('blog.oku') }}{!! App\Support\Icons::svg('ok') !!}</span>@endif
            </div>
        </div>
    </a>
</article>
