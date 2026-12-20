@php
    $report = $this->report;
    $totals = $report->totals();
    $number = fn ($n) => number_format($n, 0, ',', '.');
    $diff = $totals['ziyaretci'] - $totals['onceki'];
@endphp
<x-filament-panels::page>
    @vite('resources/css/panel.css')
    <div class="dc">
        @include('filament.aralik')
        <dl class="dc-sayilar">
            <div><dt>Ziyaretçi</dt><dd>{{ $number($totals['ziyaretci']) }}</dd><small>{{ $diff === 0 ? 'Önceki dönemle aynı' : 'Önceki döneme göre '.$number(abs($diff)).($diff > 0 ? ' fazla' : ' az') }}</small></div>
            <div><dt>Sayfa görüntüleme</dt><dd>{{ $number($totals['goruntuleme']) }}</dd><small>Ziyaretçi başına {{ number_format($totals['goruntuleme'] / max(1, $totals['ziyaretci']), 1, ',', '.') }} sayfa</small></div>
            <div><dt>Günlük ortalama</dt><dd>{{ ($avg = $totals['ziyaretci'] / $report->days()) >= 10 || $avg == 0 ? $number($avg) : number_format($avg, 1, ',', '.') }}</dd><small>ziyaretçi, {{ $report->days() }} gün</small></div>
            <div><dt>Satın Al tıklaması</dt><dd>{{ $number($this->clicks) }}</dd><small><a href="{{ App\Filament\Pages\ClickReportPage::getUrl(['bas' => $this->from, 'son' => $this->to]) }}">Satın Al raporunu aç</a></small></div>
        </dl>
        @if ($totals['goruntuleme'])
            @include('filament.grafik', ['series' => $report->series(), 'unit' => 'ziyaretçi', 'title' => $report->daily() ? 'Günlere göre ziyaretçi' : 'Aylara göre ziyaretçi'])
            <div class="dc-uclu">
                @foreach (['kaynak' => ['Nereden geldiler?', 'Doğrudan: adresi yazan, sık kullanılanlardan ya da kaynağını söylemeyen uygulamalardan gelenler'], 'cihaz' => ['Hangi cihazla?', null], 'dil' => ['Hangi dilde?', 'O gün ilk açtıkları sayfaya göre']] as $kind => [$heading, $note])
                    <x-filament::section :heading="$heading" :description="$note">
                        <ul class="dc-paylar">
                            @foreach ($report->split($kind) as $row)
                                <li><span>{{ $row['ad'] }}</span><b>{{ $number($row['sayi']) }}</b><em>%{{ number_format($row['pay'], 0, ',', '.') }}</em><i><u style="width:{{ max(1, $row['pay']) }}%"></u></i></li>
                            @endforeach
                        </ul>
                    </x-filament::section>
                @endforeach
            </div>
        @endif
    </div>
    {{ $this->table }}
</x-filament-panels::page>
