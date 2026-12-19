@php
    $report = $this->report;
    $totals = $report->totals();
    $series = $report->series();
    $peak = $series->max('sayi');
    // Eksen en yakın yuvarlak sayıya çıkar: 7 → 8, 43 → 60
    $step = max(1, $peak / 4);
    $unit = 10 ** floor(log10($step));
    $step = (int) ceil(collect([1, 2, 5, 10])->map(fn ($m) => $m * $unit)->first(fn ($s) => $s >= $step));
    $top = $step * 4;
    $every = max(1, (int) ceil($series->count() / 8));
    $number = fn ($n) => number_format($n, 0, ',', '.');
    $diff = $totals['toplam'] - $totals['onceki'];
@endphp
<x-filament-panels::page>
    @vite('resources/css/panel.css')
    <div class="dc">
        <div class="dc-aralik">
            @foreach ($this::PRESETS as $days => $label)
                <x-filament::button size="sm" :color="$report->days() === $days && $report->to->isToday() ? 'primary' : 'gray'" wire:click="preset({{ $days }})">{{ $label }}</x-filament::button>
            @endforeach
            <label>Başlangıç <input type="date" wire:model.live.debounce.600ms="from" max="{{ today()->toDateString() }}"></label>
            <label>Bitiş <input type="date" wire:model.live.debounce.600ms="to" max="{{ today()->toDateString() }}"></label>
        </div>
        <dl class="dc-sayilar">
            <div><dt>Toplam tıklama</dt><dd>{{ $number($totals['toplam']) }}</dd><small>{{ $diff === 0 ? 'Önceki dönemle aynı' : 'Önceki döneme göre '.$number(abs($diff)).($diff > 0 ? ' fazla' : ' az') }}</small></div>
            <div><dt>Günlük ortalama</dt><dd>{{ number_format($totals['toplam'] / $report->days(), 1, ',', '.') }}</dd><small>{{ $report->days() }} gün</small></div>
            <div><dt>Ön siparişten</dt><dd>{{ $number($totals['onsiparis']) }}</dd><small>Ön siparişteki ürünler</small></div>
            <div><dt>İngilizce siteden</dt><dd>{{ $number($totals['ingilizce']) }}</dd><small>Kalanı Türkçe siteden</small></div>
        </dl>
        @if ($totals['toplam'])
            <x-filament::section :heading="$report->days() > 92 ? 'Aylara göre tıklama' : 'Günlere göre tıklama'">
                <div class="dc-grafik" role="img" aria-label="Tıklama grafiği. Sayılar altındaki tabloda." x-data="{ i: null, d: @js($series->map(fn ($s) => [$s['ad'], $number($s['sayi'])])->values()) }" x-on:mouseleave="i = null" wire:key="grafik-{{ $this->from }}-{{ $this->to }}">
                    @foreach (range(0, 4) as $line)
                        <div class="dc-izgara" style="bottom:{{ $line * 25 }}%"><span>{{ $number($line * $step) }}</span></div>
                    @endforeach
                    <div class="dc-cubuklar">
                        @foreach ($series as $i => $s)
                            <div x-on:mouseenter="i = {{ $i }}" x-on:click="i = {{ $i }}"><i style="height:{{ round($s['sayi'] / $top * 100, 2) }}%"></i>@if ($i % $every === 0)<span class="et">{{ $s['kisa'] }}</span>@endif</div>
                        @endforeach
                    </div>
                    <div class="dc-ipucu" x-show="i !== null" x-cloak x-bind:style="`left:${Math.min(92, Math.max(8, ((i ?? 0) + .5) / d.length * 100))}%;top:0`"><b x-text="d[i ?? 0][1] + ' tıklama'"></b><span x-text="d[i ?? 0][0]"></span></div>
                </div>
                <details><summary>Tablo olarak göster</summary>
                    <div class="dc-tablo"><table><thead><tr><th>Tarih</th><th>Tıklama</th></tr></thead><tbody>@foreach ($series as $s)<tr><td>{{ $s['ad'] }}</td><td>{{ $number($s['sayi']) }}</td></tr>@endforeach</tbody></table></div>
                </details>
            </x-filament::section>
        @endif
    </div>
    {{ $this->table }}
</x-filament-panels::page>
