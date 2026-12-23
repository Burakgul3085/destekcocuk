{{-- "Ne kadar büyük?": kitap ile bir A4 kâğıt aynı ölçekte yan yana. Ölçüler panelde girilen en ve boydan gelir --}}
@props(['edition', 'title', 'size'])
@php
    [$w, $h] = [$edition->width_mm, $edition->height_mm];
    $k = min(150 / max($h, 297), 250 / ($w + 210)); // milimetre başına piksel: ikisi birden karta sığar
    $css = fn (float $mm) => 'calc('.round($mm * $k, 1).'px*var(--k,1))'; // --k: çok dar ekranda çizim bütünüyle küçülür
@endphp
<figure class="olcek">
    <figcaption><strong>{{ t('kitap.boyu') }}</strong><span>{{ t('kitap.boyu_not') }}</span></figcaption>
    <div class="olcekresim">
        <span class="olcekkitap"><span style="width:{{ $css($w) }};height:{{ $css($h) }}"><x-kapak :edition="$edition" :title="$title"/></span><small>{{ $size }}</small></span>
        <span class="olcekkagit"><span style="width:{{ $css(210) }};height:{{ $css(297) }}"></span><small>{{ t('kitap.a4') }}</small></span>
    </div>
</figure>
