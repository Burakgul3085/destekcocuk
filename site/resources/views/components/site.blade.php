@props(['title' => null, 'description' => null, 'index' => true, 'path' => ''])
@php
    use App\Models\Media;
    use App\Support\Settings;
    use App\Support\Theme;

    $name = Settings::get('site.name');
    $logo = Settings::get('site.logo') ? Media::find(Settings::get('site.logo')) : null;
    $icon = Settings::get('site.favicon') ? Media::find(Settings::get('site.favicon')) : null;
    $other = app()->getLocale() === 'en' ? 'tr' : 'en';
    $fonts = array_intersect_key(
        ['grandstander' => 'resources/css/yazi/grandstander.css', 'dynapuff' => 'resources/css/yazi/dynapuff.css', 'baloo-2' => 'resources/css/yazi/baloo-2.css', 'andika' => 'resources/css/yazi/andika.css', 'nunito' => 'resources/css/yazi/nunito.css'],
        array_flip([Settings::get('theme.heading_font'), Settings::get('theme.body_font')]),
    );
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $title ? "{$title} – {$name}" : $name.' – '.Settings::text('site.slogan') }}</title>
    <meta name="description" content="{{ $description ?? Settings::text('site.description') }}">
    <meta name="theme-color" content="{{ Settings::get('theme.sea') }}">
    @if ($index)
        <link rel="canonical" href="{{ locale_url($path) }}">
        <link rel="alternate" hreflang="tr" href="{{ locale_url($path, 'tr') }}">
        <link rel="alternate" hreflang="en" href="{{ locale_url($path, 'en') }}">
    @else
        <meta name="robots" content="noindex">
    @endif
    <link rel="icon" href="{{ $icon?->url(480) ?? asset('ikon.svg') }}">
    @vite([...array_values($fonts), 'resources/css/site.css'])
    <style nonce="{{ Vite::cspNonce() }}">{!! Theme::css() !!}</style>
</head>
<body {{ $attributes }}>
    <a class="atla" href="#icerik">{{ t('genel.icerige_gec') }}</a>
    <header class="ust">
        <a class="logo" href="{{ locale_url() }}">
            @if ($logo)
                <img src="{{ $logo->url(480) }}" alt="{{ $name }}" width="{{ $logo->width }}" height="{{ $logo->height }}">
            @else
                <img src="{{ asset('gorsel/ordek.svg') }}" alt="" width="54" height="46"><span>{{ $name }}</span>
            @endif
        </a>
        <a class="dil" href="{{ locale_url($path, $other) }}" hreflang="{{ $other }}" aria-label="{{ t('genel.dil') }}">{{ strtoupper($other) }}</a>
    </header>
    <main id="icerik">{{ $slot }}</main>
    <footer>
        <p>{{ Settings::text('site.company') }}</p>
        <p>© {{ now()->year }} {{ $name }}</p>
    </footer>
</body>
</html>
