{{-- Gün ve saat haritası (ikişer saatlik kutular) ile haftanın günleri. $hours: 7×24, $weekdays · $unit --}}
@php
    $unit ??= 'tıklama';
    $boxes = collect($hours)->map(fn ($h) => array_map('array_sum', array_chunk($h, 2)));
    $most = max(1, $boxes->flatten()->max());
    $level = fn ($n) => $n === 0 ? 0 : max(1, (int) ceil($n / $most * 5));
    $best = max(.01, $weekdays->max('ortalama'));
    $short = ['Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt', 'Paz'];
@endphp
<div @class(['rp-isi', 'rp-kalabalik' => $most >= 100]) x-data="{ y: null }">
    <table>
        <caption class="rp-gizli">Haftanın gününe ve saate göre {{ $unit }}</caption>
        <thead><tr><td></td>@foreach (range(0, 22, 2) as $h)<th scope="col">{{ sprintf('%02d', $h) }}</th>@endforeach</tr></thead>
        <tbody>
            @foreach ($boxes as $d => $row)
                <tr><th scope="row"><abbr title="{{ App\Support\ClickReport::DAYS[$d] }}">{{ $short[$d] }}</abbr></th>
                    @foreach ($row as $h => $n)<td data-k="{{ $level($n) }}" x-on:mouseenter="y = @js(sprintf('%s, %02d.00 ile %02d.00 arası: %s %s', App\Support\ClickReport::DAYS[$d], $h * 2, $h * 2 + 2, number_format($n, 0, ',', '.'), $unit))" x-on:click="y = @js(sprintf('%s, %02d.00 ile %02d.00 arası: %s %s', App\Support\ClickReport::DAYS[$d], $h * 2, $h * 2 + 2, number_format($n, 0, ',', '.'), $unit))" x-on:mouseleave="y = null"><span>{{ $n ?: '' }}</span></td>@endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="rp-olcek"><span x-text="y ?? 'Her kutu iki saati gösterir. Üzerine gelince ya da dokununca sayısı burada yazar.'">Her kutu iki saati gösterir. Üzerine gelince ya da dokununca sayısı burada yazar.</span><span aria-hidden="true">Az @foreach (range(0, 5) as $k)<i data-k="{{ $k }}"></i>@endforeach Çok</span></p>
</div>
<h4 class="rp-ara">Haftanın günleri, gün başına ortalama {{ $unit }}</h4>
<ol class="rp-gunler">
    @foreach ($weekdays as $d => $w)<li title="{{ $w['ad'] }}: toplam {{ $w['sayi'] }} {{ $unit }}, aralıkta {{ $w['kez'] }} kez"><b>{{ number_format($w['ortalama'], $w['ortalama'] >= 10 ? 0 : 1, ',', '.') }}</b><i style="--h:{{ round($w['ortalama'] / $best, 3) }}"></i><span>{{ $short[$d] }}</span></li>@endforeach
</ol>
