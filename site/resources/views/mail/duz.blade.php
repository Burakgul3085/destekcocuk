@php
    $plain = fn ($html) => trim(html_entity_decode(strip_tags(preg_replace(['~<a [^>]*href="([^"]+)"[^>]*>(.*?)</a>~su', '~<li[^>]*>~i', '~<br\s*/?>|</(p|h\d|li|tr|blockquote)>~i'], ['$2 ($1)', '- ', "$0\n"], $html)), ENT_QUOTES | ENT_HTML5));
    $lines = collect($parts)->map(fn ($p) => match ($p[0]) {
        'dugme' => "{$p[1]}:\n{$p[2]}",
        'tablo' => collect($p[1])->map(fn ($row) => "{$row[0]}: {$row[1]}")->join("\n"),
        'html' => $plain($p[1]),
        'gorsel' => $p[3] ?: null,
        'alinti' => '“'.$p[1].'”'.($p[2] ? " {$p[2]}" : ''),
        'kitaplar' => collect($p[1])->map(fn ($b) => trim("{$b['ad']} {$b['fiyat']}")."\n{$b['adres']}")->join("\n\n"),
        default => $p[1],
    })->filter();
@endphp
{!! $lines->join("\n\n") !!}

--
{!! App\Support\Settings::get('site.name') !!}
{!! lroute('home', [], $language) !!}
@if ($leave)

{!! t('posta.cikis') !!}: {!! $leave !!}
@endif
