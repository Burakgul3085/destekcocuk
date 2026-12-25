{{-- Kartın içindeki küçük çizgi; yalnız gidişi gösterir, sayısı kartta yazar. $series: sayi --}}
@php
    $top = max(1, $series->max('sayi'));
    $last = max(1, $series->count() - 1);
    $line = $series->values()->map(fn ($p, $i) => ($i ? 'L' : 'M').round($i / $last * 200, 1).' '.round(38 - $p['sayi'] / $top * 34, 1))->join('');
@endphp
<svg class="ap-kivilcim" viewBox="0 0 200 40" preserveAspectRatio="none" aria-hidden="true"><path class="dolgu" d="{{ $line }}L200 40L0 40Z"/><path d="{{ $line }}"/></svg>
