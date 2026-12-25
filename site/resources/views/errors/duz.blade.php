{{-- Veritabanı çökse bile açılmalı: ayarlara ve yazılara dokunmaz, hazır metinleri kullanır. $kod: config/metinler.php'deki yazı --}}
@php($en = request()->is('en', 'en/*'))
@php($m = fn (string $key) => config('metinler')[$key][$en ? 'en' : 'tr'])
<!doctype html>
<html lang="{{ $en ? 'en' : 'tr' }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
    <title>{{ $m("{$kod}.baslik") }}</title>
    <style nonce="{{ Vite::cspNonce() }}">body{margin:0;min-height:100vh;display:grid;place-content:center;justify-items:center;text-align:center;padding:2rem;box-sizing:border-box;background:#C6EBE6;color:#141C2B;font:1.15rem/1.6 "Trebuchet MS",sans-serif}h1{font-size:clamp(2rem,6vw,3.6rem);line-height:1.1;margin:1rem 0 .5rem}a{color:inherit;font-weight:700}</style>
</head>
<body>
    <img src="/gorsel/ordek.webp" alt="" width="220">
    <h1>{{ $m("{$kod}.baslik") }}</h1>
    <p>{{ $m("{$kod}.metin") }}</p>
    <p><a href="{{ $en ? '/en' : '/' }}">{{ $m('genel.anasayfa') }}</a></p>
</body>
</html>
