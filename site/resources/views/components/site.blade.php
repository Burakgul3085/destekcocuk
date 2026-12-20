@props(['title' => null, 'description' => null, 'index' => true, 'scene' => false, 'image' => null, 'script' => null, 'seo' => null, 'type' => 'website', 'schema' => []])
@php
    use App\Models\Media;
    use App\Support\Menus;    use App\Support\Settings;
    use App\Support\Theme;

    $name = Settings::get('site.name');
    $logo = Settings::get('site.logo') ? Media::find(Settings::get('site.logo')) : null;
    $icon = Settings::get('site.favicon') ? Media::find(Settings::get('site.favicon')) : null;
    $other = app()->getLocale() === 'en' ? 'tr' : 'en';
    $brands = Menus::brands();
    $legal = Menus::items('yasal');
    $social = Menus::social();
    $contact = App\Support\Contact::info();
    $full = $seo?->seo('title') ?: ($title ? "{$title} – {$name}" : $name.' – '.Settings::text('site.slogan'));
    $about = Str::limit(trim(preg_replace('/\s+/u', ' ', $seo?->seo('description') ?: $description ?: Settings::text('site.description'))), 170);
    $index = $index && Settings::get('seo.indexing');
    $share = $image ? url($image) : (($default = Settings::get('seo.image') ? Media::find(Settings::get('seo.image')) : null) ? url($default->url(1600)) : null);
    $analytics = Settings::get('stats.ga');
    $cookiePage = $analytics && Settings::get('stats.cookie_page') ? App\Models\Page::published()->find(Settings::get('stats.cookie_page')) : null;
    [$first, $rest] = array_pad(explode(' ', $name, 2), 2, null);
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $full }}</title>
    <meta name="description" content="{{ $about }}">
    <meta name="theme-color" content="{{ App\Support\Theme::color('sea') }}">
    <meta property="og:site_name" content="{{ $name }}">
    <meta property="og:type" content="{{ $type }}">
    <meta property="og:title" content="{{ $seo?->seo('title') ?: $title ?? $name }}">
    <meta property="og:description" content="{{ $about }}">
    <meta property="og:url" content="{{ same_page(app()->getLocale()) }}">
    <meta property="og:locale" content="{{ app()->getLocale() === 'en' ? 'en_US' : 'tr_TR' }}">
    <meta name="twitter:card" content="{{ $share ? 'summary_large_image' : 'summary' }}">
    @if ($share)
        <meta property="og:image" content="{{ $share }}">
    @endif
    @if (Settings::get('seo.verify'))
        <meta name="google-site-verification" content="{{ Settings::get('seo.verify') }}">
    @endif
    @if ($index)
        <link rel="canonical" href="{{ same_page(app()->getLocale()) }}">
        <link rel="alternate" hreflang="tr" href="{{ same_page('tr') }}">
        <link rel="alternate" hreflang="en" href="{{ same_page('en') }}">
        <link rel="alternate" hreflang="x-default" href="{{ same_page('tr') }}">
    @else
        <meta name="robots" content="noindex">
    @endif
    <link rel="alternate" type="application/rss+xml" title="{{ $name }} – {{ t('menu.posts') }}" href="{{ lroute('posts.feed') }}">
    <script type="application/ld+json" nonce="{{ Vite::cspNonce() }}">{!! App\Support\Seo::graph($schema) !!}</script>
    <link rel="icon" href="{{ $icon?->url(480) ?? asset('ikon.svg') }}">
    @foreach (Theme::fontFiles() as $file)
        <link rel="preload" as="font" type="font/woff2" href="{{ $file }}" crossorigin>
    @endforeach
    <script nonce="{{ Vite::cspNonce() }}">document.documentElement.classList.add('js')</script>
    @vite([...Theme::fontSheets(), 'resources/css/site.css', 'resources/js/site.js', ...array_filter((array) $script)])
    <style nonce="{{ Vite::cspNonce() }}">{!! Theme::css() !!}</style>
</head>
<body {{ $attributes->class(['sahnede' => $scene]) }}>
    <a class="atla" href="#icerik">{{ t('genel.icerige_gec') }}</a>
    <header class="ust">
        <a class="logo" href="{{ lroute('home') }}" aria-label="{{ $name }}">
            @if ($logo)
                <img src="{{ $logo->url(480) }}" alt="" width="{{ $logo->width }}" height="{{ $logo->height }}">
            @else
                <img src="{{ asset('gorsel/ordek.svg') }}" alt="" width="54" height="46"><span>@if ($rest)<b>{{ $first }}</b><i>{{ $rest }}</i>@else<i>{{ $first }}</i>@endif</span>
            @endif
        </a>
        <nav id="menu" aria-label="{{ t('menu.ad') }}">
            @foreach (Menus::items('ust') as $item)
                <a href="{{ $item['adres'] }}" @if ($item['acik']) aria-current="page" @endif @if ($item['dis']) target="_blank" rel="noopener" @endif>{{ $item['ad'] }}</a>
            @endforeach
        </nav>
        <div class="arac">
            <a class="ara" href="{{ lroute('books.index') }}" aria-label="{{ t('arama.ac') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10.5 4a6.5 6.5 0 1 0 0 13a6.500 6.500 0 1 0 0-13M15.500 15.500L20 20"/></svg></a>
            <a class="dil" href="{{ same_page($other, true) }}" hreflang="{{ $other }}" aria-label="{{ t('genel.dil') }}">{{ strtoupper($other) }}</a>
            <button type="button" class="hareket"><svg viewBox="0 0 24 24" aria-hidden="true"><path class="dur" d="M8 5v14M16 5v14"/><path class="oyna" d="M8 5l11 7-11 7z"/></svg></button>
            <button type="button" class="menuac" aria-expanded="false" aria-controls="menu" aria-label="{{ t('menu.ac') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
        </div>
    </header>
    <main id="icerik">{{ $slot }}</main>
    <footer>
        <x-dalgalar/>
        <div class="alt">
            <div>
                <p class="altslogan">{{ Settings::text('site.slogan') }}</p><p>{!! nl2br(e(Settings::text('site.company'))) !!}</p>
                @if ($contact['telefonlar'] || $contact['epostalar'] || $contact['whatsapp'])
                    <p class="altiletisim">@foreach ($contact['telefonlar'] as $p)<a href="{{ $p['adres'] }}">{{ $p['no'] }}</a>@endforeach @foreach ($contact['epostalar'] as $e)<a href="mailto:{{ $e['adres'] }}">{{ $e['adres'] }}</a>@endforeach @if ($contact['whatsapp'])<a href="{{ $contact['whatsapp'] }}" target="_blank" rel="noopener">WhatsApp</a>@endif</p>
                @endif
                @if ($social)
                    <nav class="sosyal" aria-label="{{ t('menu.sosyal') }}">@foreach ($social as $s)<a href="{{ $s['adres'] }}" target="_blank" rel="noopener">{{ $s['ad'] }}</a>@endforeach</nav>
                @endif
            </div>
            <nav aria-label="{{ t('menu.alt') }}">
                @foreach (Menus::items('alt') as $item)
                    <a href="{{ $item['adres'] }}" @if ($item['dis']) target="_blank" rel="noopener" @endif>{{ $item['ad'] }}</a>
                @endforeach
            </nav>
            @if ($brands->isNotEmpty())
                <div class="markalar"><p>{{ t('menu.markalar') }}</p><ul>@foreach ($brands as $b)<li>@if ($b['adres'])<a href="{{ $b['adres'] }}" target="_blank" rel="noopener" @if ($b['logo']) aria-label="{{ $b['ad'] }}" @endif>@endif @if ($b['logo'])<img src="{{ $b['logo']->url(480) }}" alt="{{ $b['adres'] ? '' : $b['ad'] }}" width="{{ $b['logo']->width }}" height="{{ $b['logo']->height }}" loading="lazy">@else{{ $b['ad'] }}@endif @if ($b['adres'])</a>@endif</li>@endforeach</ul></div>
            @endif
            <div class="hak"><p>© {{ now()->year }} {{ $name }}</p>
                @if ($legal || $analytics)<nav aria-label="{{ t('menu.yasal') }}">@foreach ($legal as $item)<a href="{{ $item['adres'] }}" @if ($item['dis']) target="_blank" rel="noopener" @endif>{{ $item['ad'] }}</a>@endforeach @if ($analytics)<button type="button" class="cerezac" hidden>{{ t('cerez.ayar') }}</button>@endif</nav>@endif
            </div>
        </div>
    </footer>
    <dialog class="arama" aria-label="{{ t('arama.ac') }}">
        <form action="{{ lroute('books.index') }}" data-ara="{{ lroute('search') }}">
            <label class="gizli" for="q">{{ t('arama.kutu') }}</label>
            <input id="q" name="q" type="search" placeholder="{{ t('arama.kutu') }}" autocomplete="off" maxlength="80">
            <button type="button" class="kucuk kapa">{{ t('genel.kapat') }}</button>
        </form>
        <ul></ul>
        <p hidden>{{ t('arama.yok') }}</p>
        <a class="metinlink tumu" href="#" hidden>{{ t('arama.tumu') }}</a>
    </dialog>
    @if ($analytics)
        <section class="cerez" hidden aria-labelledby="cerez-baslik">
            <div><h2 id="cerez-baslik">{{ t('cerez.baslik') }}</h2><p>{{ t('cerez.metin') }} @if ($cookiePage)<a href="{{ lroute('pages.show', $cookiePage->slug) }}">{{ t('cerez.politika') }}</a>@endif</p></div>
            <div class="cerezdugme"><button type="button" class="dugme koyu" data-cerez="0">{{ t('cerez.red') }}</button><button type="button" class="dugme koyu" data-cerez="1">{{ t('cerez.kabul') }}</button></div>
        </section>
        <script type="application/json" id="analiz">{!! Js::encode(['id' => $analytics]) !!}</script>
    @endif
    <script type="application/json" id="metin">{!! Js::encode(['dur' => t('hareket.durdur'), 'oyna' => t('hareket.baslat'), 'sayac' => route('sayac', [], false)]) !!}</script>
</body>
</html>
