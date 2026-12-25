{{-- Bir sayfanın kendi raporu. $p: sayfa satırı, $report, $edit: panelde açılacağı yer, $site: sitedeki adresi --}}
@php
    use App\Support\VisitReport;
    $number = fn ($n, $d = 0) => number_format($n, $d, ',', '.');
    $diff = $p['ziyaretci'] - $p['onceki'];
    $soon = 'Bu sayfa için bu bilgi henüz yok.';
@endphp
<div class="dc rp">
    <div class="rp-urun">@if ($p['kapak'])<span class="rp-kapak"><img src="{{ $p['kapak'] }}" alt=""></span>@endif<div><b>{{ $p['ad'] }}</b><small>{{ VisitReport::TYPES[$p['tur']] ?? '' }}{{ $p['silindi'] ? ', silinmiş' : '' }}</small>@if ($edit)<a href="{{ $edit }}">Panelde aç</a>@endif @if ($site)<a href="{{ $site }}" target="_blank" rel="noopener">Sitede gör</a>@endif</div></div>
    <dl class="rp-kartlar rp-dar">
        <div><dt>Ziyaretçi</dt><dd>{{ $number($p['ziyaretci']) }}</dd><small>{{ $diff ? $number(abs($diff)).($diff > 0 ? ' fazla' : ' az').', önceki döneme göre' : 'Önceki dönemle aynı' }}</small></div>
        <div><dt>Sayfa görüntüleme</dt><dd>{{ $number($p['goruntuleme']) }}</dd><small>{{ $p['tiklama'] === null ? 'Aynı kişinin yeniden açması da sayılır' : 'Satın Al’a '.$number($p['tiklama']).' kez basıldı' }}</small></div>
        <div><dt>Sayfada kalma</dt><dd class="rp-kucuk">{{ VisitReport::time($p['sure']) }}</dd><small>{{ $p['sure'] === null ? 'Yeni ölçülüyor' : 'Ortalama, sayfa açıkken' }}</small></div>
    </dl>
    <section><h3>{{ $report->daily() ? 'Günlere göre ziyaretçi' : 'Aylara göre ziyaretçi' }}</h3>@include('filament.rapor.cizgi', ['series' => $report->series('visitors', $p['anahtar']), 'before' => null, 'unit' => 'ziyaretçi', 'label' => $p['ad'].' ziyaretçileri'])</section>
    <section><h3>Bu sayfaya sitenin neresinden geçmişler?</h3>@include('filament.rapor.cubuk', ['rows' => $report->moves($p['anahtar'], true), 'empty' => $soon])</section>
    <section><h3>Buradan sonra nereye gitmişler?</h3>@include('filament.rapor.cubuk', ['rows' => $report->moves($p['anahtar'], false), 'empty' => $soon])</section>
</div>
