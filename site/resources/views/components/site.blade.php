@props(['title' => null, 'description' => null, 'index' => true, 'scene' => false, 'image' => null, 'script' => null])
@php
    use App\Models\Media;
    use App\Support\Catalog;
    use App\Support\Settings;
    use App\Support\Theme;

    $name = Settings::get('site.name');
    $logo = Settings::get('site.logo') ? Media::find(Settings::get('site.logo')) : null;
    $icon = Settings::get('site.favicon') ? Media::find(Settings::get('site.favicon')) : null;
    $other = app()->getLocale() === 'en' ? 'tr' : 'en';
    $menu = Catalog::menu();
    $current = preg_replace('/^(tr|en)\.(\w+).*$/', '$2.index', (string) request()->route()?->getName());
    $fonts = array_intersect_key(
        ['grandstander' => 'resources/css/yazi/grandstander.css', 'dynapuff' => 'resources/css/yazi/dynapuff.css', 'baloo-2' => 'resources/css/yazi/baloo-2.css', 'andika' => 'resources/css/yazi/andika.css', 'nunito' => 'resources/css/yazi/nunito.css'],
        array_flip([Settings::get('theme.heading_font'), Settings::get('theme.body_font')]),
    );
    $full = $title ? "{$title} – {$name}" : $name.' – '.Settings::text('site.slogan');
    [$first, $rest] = array_pad(explode(' ', $name, 2), 2, null);
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $full }}</title>
    <meta name="description" content="{{ Str::limit($description ?: Settings::text('site.description'), 170) }}">
    <meta name="theme-color" content="{{ Settings::get('theme.sea') }}">
    <meta property="og:title" content="{{ $title ?? $name }}">
    @if ($image)
        <meta property="og:image" content="{{ url($image) }}">
    @endif
    @if ($index)
        <link rel="canonical" href="{{ same_page(app()->getLocale()) }}">
        <link rel="alternate" hreflang="tr" href="{{ same_page('tr') }}">
        <link rel="alternate" hreflang="en" href="{{ same_page('en') }}">
    @else
        <meta name="robots" content="noindex">
    @endif
    <link rel="icon" href="{{ $icon?->url(480) ?? asset('ikon.svg') }}">
    @foreach (Theme::fontFiles() as $file)
        <link rel="preload" as="font" type="font/woff2" href="{{ $file }}" crossorigin>
    @endforeach
    <script nonce="{{ Vite::cspNonce() }}">document.documentElement.classList.add('js')</script>
    @vite([...array_values($fonts), 'resources/css/site.css', 'resources/js/site.js', ...array_filter([$script])])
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
            @foreach ($menu as $route => $label)
                <a href="{{ lroute($route) }}" @if ($current === $route) aria-current="page" @endif>{{ $label }}</a>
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
            <div><p class="altslogan">{{ Settings::text('site.slogan') }}</p><p>{{ Settings::text('site.company') }}</p></div>
            <nav aria-label="{{ t('menu.alt') }}">
                @foreach ($menu as $route => $label)
                    <a href="{{ lroute($route) }}">{{ $label }}</a>
                @endforeach
            </nav>
            <p class="hak">© {{ now()->year }} {{ $name }}</p>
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
    <script type="application/json" id="metin">{!! Js::encode(['dur' => t('hareket.durdur'), 'oyna' => t('hareket.baslat')]) !!}</script>
</body>
</html>
