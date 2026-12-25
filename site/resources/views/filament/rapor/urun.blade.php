{{-- Bir ürünün kendi raporu. $p: ürün satırı, $report: yalnız o ürünün raporu, $url: panelde açılacağı yer --}}
@php
    $number = fn ($n, $d = 0) => number_format($n, $d, ',', '.');
    $diff = $p['sayi'] - $p['onceki'];
@endphp
<div class="dc rp">
    <div class="rp-urun"><span class="rp-kapak">@if ($p['kapak'])<img src="{{ $p['kapak'] }}" alt="">@endif</span><div><b>{{ $p['ad'] }}</b><small>{{ $p['durum'] }}@if ($p['fiyat'] !== null), {{ tl($p['fiyat']) }}@endif</small>@if ($url)<a href="{{ $url }}">Panelde aç</a>@endif</div></div>
    <dl class="rp-kartlar rp-dar">
        <div><dt>Tıklama</dt><dd>{{ $number($p['sayi']) }}</dd><small>{{ $diff ? $number(abs($diff)).($diff > 0 ? ' fazla' : ' az').', önceki döneme göre' : 'Önceki dönemle aynı' }}</small></div>
        <div><dt>Sayfasına bakan</dt><dd>{{ $p['silindi'] ? '–' : $number($p['bakan']) }}</dd><small>{{ $p['oran'] === null ? 'Oran için yeterli bilgi yok' : 'Her 100 bakışta '.$number($p['oran'], 1).' tıklama' }}</small></div>
        <div><dt>Son tıklama</dt><dd class="rp-kucuk">{{ $p['zaman']->locale('tr')->isoFormat('D MMMM') }}</dd><small>{{ $p['zaman']->locale('tr')->isoFormat('dddd') }}, {{ $p['zaman']->format('H.i') }}</small></div>
    </dl>
    <section><h3>{{ $report->daily() ? 'Günlere göre' : 'Aylara göre' }}</h3>@include('filament.rapor.cizgi', ['series' => $report->series(), 'before' => null, 'unit' => 'tıklama', 'label' => $p['ad'].' tıklamaları'])</section>
    @foreach (['cihaz' => 'Hangi cihazla?', 'kaynak' => 'Siteye nereden gelmişler?'] as $kind => $title)
        <section><h3>{{ $title }}</h3>@include('filament.rapor.cubuk', ['rows' => $report->split($kind), 'empty' => 'Bu ürünün tıklamalarında bu bilgi henüz yok.'])</section>
    @endforeach
    <section><h3>Bu sayfaya nereden geçmişler?</h3>@include('filament.rapor.cubuk', ['rows' => $report->cameFrom(6), 'empty' => 'Bu ürünün tıklamalarında bu bilgi henüz yok.'])</section>
</div>
