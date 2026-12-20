@php
    $report = $this->report;
    $totals = $report->totals();
    $number = fn ($n) => number_format($n, 0, ',', '.');
    $diff = $totals['toplam'] - $totals['onceki'];
@endphp
<x-filament-panels::page>
    @vite('resources/css/panel.css')
    <div class="dc">
        @include('filament.aralik')
        <dl class="dc-sayilar">
            <div><dt>Toplam tıklama</dt><dd>{{ $number($totals['toplam']) }}</dd><small>{{ $diff === 0 ? 'Önceki dönemle aynı' : 'Önceki döneme göre '.$number(abs($diff)).($diff > 0 ? ' fazla' : ' az') }}</small></div>
            <div><dt>Günlük ortalama</dt><dd>{{ number_format($totals['toplam'] / $report->days(), 1, ',', '.') }}</dd><small>{{ $report->days() }} gün</small></div>
            <div><dt>Ön siparişten</dt><dd>{{ $number($totals['onsiparis']) }}</dd><small>Ön siparişteki ürünler</small></div>
            <div><dt>İngilizce siteden</dt><dd>{{ $number($totals['ingilizce']) }}</dd><small>Kalanı Türkçe siteden</small></div>
        </dl>
        @if ($totals['toplam'])
            @include('filament.grafik', ['series' => $report->series(), 'unit' => 'tıklama', 'title' => $report->daily() ? 'Günlere göre tıklama' : 'Aylara göre tıklama'])
        @endif
    </div>
    {{ $this->table }}
</x-filament-panels::page>
