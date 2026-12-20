{{-- Tek serili sütun grafiği. $series: ad, kisa, sayi · $unit: "tıklama" · $title --}}
@php
    $number = fn ($n) => number_format($n, 0, ',', '.');
    // Eksen en yakın yuvarlak sayıya çıkar: 7 → 8, 43 → 60
    $step = max(1, $series->max('sayi') / 4);
    $round = 10 ** floor(log10($step));
    $step = (int) ceil(collect([1, 2, 5, 10])->map(fn ($m) => $m * $round)->first(fn ($s) => $s >= $step));
    $every = max(1, (int) ceil($series->count() / 8));
@endphp
<x-filament::section :heading="$title">
    <div class="dc-grafik" role="img" aria-label="{{ $title }}. Sayılar altındaki tabloda." x-data="{ i: null, d: @js($series->map(fn ($s) => [$s['ad'], $number($s['sayi'])])->values()) }" x-on:mouseleave="i = null" wire:key="grafik-{{ $this->from }}-{{ $this->to }}">
        @foreach (range(0, 4) as $line)
            <div class="dc-izgara" style="bottom:{{ $line * 25 }}%"><span>{{ $number($line * $step) }}</span></div>
        @endforeach
        <div class="dc-cubuklar">
            @foreach ($series as $i => $s)
                <div x-on:mouseenter="i = {{ $i }}" x-on:click="i = {{ $i }}"><i style="height:{{ round($s['sayi'] / ($step * 4) * 100, 2) }}%"></i>@if ($i % $every === 0)<span class="et">{{ $s['kisa'] }}</span>@endif</div>
            @endforeach
        </div>
        <div class="dc-ipucu" x-show="i !== null" x-cloak x-bind:style="`left:${Math.min(92, Math.max(8, ((i ?? 0) + .5) / d.length * 100))}%;top:0`"><b x-text="d[i ?? 0][1] + ' {{ $unit }}'"></b><span x-text="d[i ?? 0][0]"></span></div>
    </div>
    <details><summary>Tablo olarak göster</summary>
        <div class="dc-tablo"><table><thead><tr><th>Tarih</th><th>{{ Str::ucfirst($unit) }}</th></tr></thead><tbody>@foreach ($series as $s)<tr><td>{{ $s['ad'] }}</td><td>{{ $number($s['sayi']) }}</td></tr>@endforeach</tbody></table></div>
    </details>
</x-filament::section>
