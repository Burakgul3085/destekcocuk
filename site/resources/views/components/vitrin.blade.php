{{-- Kitapçı rafı: her set kendi bölmesinde durur, altında karton raf etiketi. 3D kitapları resources/js/vitrin.js çizer;
     o yoksa aynı kitaplar düz durur: ilkinin kapağı, ötekilerin sırtları. --}}
@props(['sets', 'columns' => 2, 'level' => 'h2'])
@php
    use App\Enums\Stock;
    use App\Support\Rows;
    use App\Support\Theme;
    $styles = Rows::styles($sets->count(), $columns === 2 ? [2] : [3, 2]);
@endphp
<div {{ $attributes->class(['vitrin', 'uclu' => $columns === 3]) }} data-vitrin>
    <canvas aria-hidden="true"></canvas>
    <ul class="vraf" data-adet="{{ min(3, $sets->count()) }}">
        @foreach ($sets as $i => $set)
            @php
                $shelf = $set->shelf();
                $about = collect([$set->books->isNotEmpty() ? str_replace(':sayi', $set->books->count(), t('set.sayi')) : null, $set->ages()->join(', ')])->filter()->join(' · ');
            @endphp
            <li style="{{ $styles[$i] }}{{ Theme::toneCss($set->tones()) }}">
                <a class="vset" href="{{ lroute('sets.show', $set->slug) }}" data-set="{{ json_encode($shelf, JSON_UNESCAPED_UNICODE) }}">
                    <span @class(['vsahne', 'kutulu' => $set->boxed]) aria-hidden="true">
                        @foreach (array_slice($shelf['kitaplar'], 0, 12) as $n => $book)
                            @if ($n === 0)<span class="vkapak" style="--or:{{ $book['oran'] }};--ton:{{ $book['ton'][3] }}">@if ($image = $set->cover?->url(960) ?? ($book['on'] ?? null))<img src="{{ $image }}" alt="" loading="lazy" decoding="async">@else<span class="kapaksiz">{{ $book['ad'] }}</span>@endif</span>@else<span class="vsirt" style="--ton:{{ $book['ton'][4] }}"><i>{{ $book['ad'] }}</i></span>@endif
                        @endforeach
                    </span>
                    <span class="vetiket">
                        <{{ $level }}>{{ $set->label() }}</{{ $level }}>
                        @if ($about)<span class="vbilgi">{{ $about }}</span>@endif
                        <span class="valt"><x-fiyat :product="$set"/>@if ($saving = $set->gain())<em class="vkazanc" title="{{ t('set.kazanc_not') }}">{{ tl($saving) }} {{ t('set.kazanc') }}<span class="gizli">, {{ t('set.kazanc_not') }}</span></em>@endif @if ($set->stock !== Stock::InStock)<em class="vdurum">{{ t("durum.{$set->stock->value}") }}</em>@endif</span>
                    </span>
                </a>
            </li>
        @endforeach
    </ul>
</div>
