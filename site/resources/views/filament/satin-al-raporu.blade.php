@php
    use App\Filament\Resources\Books\BookResource;
    use App\Filament\Resources\BookSets\BookSetResource;
    use Filament\Support\Icons\Heroicon;
    $report = $this->report;
    $t = $report->totals();
    $funnel = $report->funnel();
    $number = fn ($n, $d = 0) => number_format($n, $d, ',', '.');
    $diff = $t['toplam'] - $t['onceki'];
    $series = $report->series();
    $peak = $series->sortByDesc('sayi')->first();
    $before = $report->daily() ? $report->previous()->series() : null;
    $previous = $report->previous();
    $day = fn ($d) => $d->locale('tr')->isoFormat('D MMMM YYYY');
    $soon = 'Bu bilgi yeni toplanmaya başladı. Satın Al’a basıldıkça burası dolacak.';
    $icons = ['artti' => Heroicon::OutlinedArrowTrendingUp, 'azaldi' => Heroicon::OutlinedArrowTrendingDown, 'ayni' => Heroicon::OutlinedMinus, 'yildiz' => Heroicon::OutlinedTrophy, 'saat' => Heroicon::OutlinedClock, 'firsat' => Heroicon::OutlinedLightBulb, 'uyari' => Heroicon::OutlinedExclamationTriangle, 'bilgi' => Heroicon::OutlinedInformationCircle];
@endphp
<x-filament-panels::page>
    @vite(['resources/css/panel.css', 'resources/css/rapor.css'])
    <div class="dc rp">
        <div class="rp-bar">
            @include('filament.aralik')
            <p>{{ $day($report->from) }} – {{ $day($report->to) }} <span>Karşılaştırılan önceki dönem: {{ $day($previous->from) }} – {{ $day($previous->to) }}</span></p>
        </div>

        <dl class="rp-kartlar">
            <div class="rp-ana">
                <dt>Satın Al tıklaması</dt>
                <dd>{{ $number($t['toplam']) }}</dd>
                <small>
                    @if ($diff !== 0)<span class="rp-fark" data-yon="{{ $diff > 0 ? 'artti' : 'azaldi' }}">{{ \Filament\Support\generate_icon_html($diff > 0 ? Heroicon::ArrowUp : Heroicon::ArrowDown) }}{{ $number(abs($diff)) }} {{ $diff > 0 ? 'fazla' : 'az' }}@if ($t['onceki']), %{{ $number(abs($diff) / $t['onceki'] * 100) }}@endif</span> önceki döneme göre @else Önceki dönemle aynı @endif
                </small>
            </div>
            <div><dt>Dükkân’a giden kişi</dt><dd>{{ $funnel ? $number($funnel['basan']) : '–' }}</dd><small>{{ $funnel ? 'Aynı kişi günde bir kez sayılır' : 'Yeni ölçülüyor, ziyaret geldikçe dolacak' }}</small></div>
            <div><dt>Ziyaretten tıklamaya</dt><dd>{{ $funnel && $funnel['gelen'] ? '%'.$number($funnel['basan'] / $funnel['gelen'] * 100, 1) : '–' }}</dd><small>{{ $funnel ? 'Siteye gelen her 100 kişiden Satın Al’a basan' : 'Yeni ölçülüyor, ziyaret geldikçe dolacak' }}</small></div>
            <div><dt>Günlük ortalama</dt><dd>{{ $number($t['toplam'] / $report->days(), 1) }}</dd><small>{{ $t['toplam'] ? ($report->daily() ? 'En yoğun gün' : 'En yoğun ay').': '.$peak['kisa'].', '.$number($peak['sayi']).' tıklama' : $report->days().' gün' }}</small></div>
            <div><dt>Tıklanan ürünlerin fiyat toplamı</dt><dd>{{ $t['toplam'] > $t['fiyatsiz'] ? tl($t['tutar']) : '–' }}</dd><small>{{ $t['fiyatsiz'] ? $number($t['fiyatsiz']).' tıklamanın o günkü fiyatı kayıtlı değil' : 'Satış geliri değildir' }}</small></div>
            <div><dt>Ön siparişten</dt><dd>{{ $number($t['onsiparis']) }}</dd><small>{{ $t['toplam'] ? 'Bütün tıklamaların %'.$number($t['onsiparis'] / $t['toplam'] * 100).' kadarı' : 'Ön siparişteki ürünler' }}</small></div>
            <div><dt>İndirimli üründen</dt><dd>{{ $t['toplam'] > $t['olcusuz'] ? $number($t['indirimli']) : '–' }}</dd><small>{{ $t['toplam'] > $t['olcusuz'] ? 'Üstü çizili eski fiyatı olan ürünler' : 'Yeni ölçülüyor, tıklama geldikçe dolacak' }}</small></div>
        </dl>

        @if ($findings = $report->findings())
            <x-filament::section heading="Bu rakamlar ne söylüyor?">
                <ul class="rp-bulgu">
                    @foreach ($findings as $f)<li data-tur="{{ $f['tur'] }}"><i aria-hidden="true">{{ \Filament\Support\generate_icon_html($icons[$f['tur']]) }}</i><div><b>{{ $f['baslik'] }}</b><p>{{ $f['metin'] }}</p></div></li>@endforeach
                </ul>
            </x-filament::section>
        @endif

        @if ($t['toplam'] === 0)
            <x-filament::section><p class="rp-hic"><b>Bu tarihlerde Satın Al’a basılmamış</b>Daha uzun bir aralık seçin. Yöneticilerin kendi denemeleri ve arama motorları sayılmaz.</p></x-filament::section>
        @else
            <x-filament::section :heading="$report->daily() ? 'Günlere göre tıklama' : 'Aylara göre tıklama'">
                <x-slot name="afterHeader">
                    @if ($before)<p class="rp-lejant"><span><i></i>Bu dönem</span><span><i class="once"></i>Önceki dönem</span></p>@endif
                </x-slot>
                @include('filament.rapor.cizgi', ['unit' => 'tıklama', 'label' => $report->daily() ? 'Günlere göre tıklama' : 'Aylara göre tıklama'])
                <details><summary>Tablo olarak göster</summary>
                    <div class="dc-tablo"><table><thead><tr><th>Tarih</th><th>Tıklama</th>@if ($before)<th>Önceki dönem</th>@endif</tr></thead><tbody>@foreach ($series as $i => $s)<tr><td>{{ $s['ad'] }}</td><td>{{ $number($s['sayi']) }}</td>@if ($before)<td>{{ $number($before[$i]['sayi']) }}</td>@endif</tr>@endforeach</tbody></table></div>
                </details>
            </x-filament::section>

            <div class="rp-uc">
                <x-filament::section heading="Hangi cihazla?" description="Satın Al’a basılan cihaz">@include('filament.rapor.halka', ['rows' => $report->split('cihaz'), 'colors' => ['Telefon' => 1, 'Bilgisayar' => 2, 'Tablet' => 3], 'empty' => $soon])</x-filament::section>
                <x-filament::section heading="Siteye nereden gelmişler?" description="Satın Al’a basanların geldiği yer">@include('filament.rapor.halka', ['rows' => $report->split('kaynak'), 'colors' => ['Google' => 1, 'Doğrudan' => 2, 'Facebook' => 3, 'Destek Dükkan' => 4, 'Instagram' => 5], 'empty' => $soon])</x-filament::section>
                <x-filament::section heading="Satışta mı, ön siparişte mi?" description="Tıklandığı günkü durumu">@include('filament.rapor.halka', ['rows' => $report->split('durum'), 'colors' => ['Satışta' => 1, 'Ön siparişte' => 2], 'empty' => $soon])</x-filament::section>
            </div>

            <div class="rp-iki">
                <x-filament::section heading="En çok tıklanan 10 ürün">@include('filament.rapor.cubuk', ['rows' => $report->products()->take(10)->map(fn ($p) => ['ad' => $p['ad'], 'sayi' => $p['sayi'], 'pay' => $p['pay'], 'kapak' => $p['kapak'], 'alt' => $p['durum']])->values(), 'empty' => ''])</x-filament::section>
                <x-filament::section heading="Hangi kitaplar ilgi görüyor?">
                    <div x-data="{ s: 'yazar' }">
                        <div class="rp-sekme" role="group" aria-label="Neye göre">@foreach (['yazar' => 'Yazar', 'yas' => 'Yaş', 'tur' => 'Tür', 'seri' => 'Seri'] as $k => $name)<button type="button" x-on:click="s = '{{ $k }}'" x-bind:aria-pressed="s === '{{ $k }}'">{{ $name }}</button>@endforeach</div>
                        @foreach (['yazar', 'yas', 'tur', 'seri'] as $k)<div x-show="s === '{{ $k }}'" @if ($k !== 'yazar') x-cloak @endif>@include('filament.rapor.cubuk', ['rows' => $report->groups($k, 10), 'empty' => $k === 'seri' ? 'Tıklanan kitapların hiçbiri bir seride değil.' : 'Tıklanan kitaplarda bu bilgi girilmemiş.'])</div>@endforeach
                    </div>
                    <p class="rp-not">Bir kitap birden çok yaşta ya da türde olabilir; o yüzden yüzdeler 100’ü geçebilir. Silinen kitaplar ve setler burada yer almaz.</p>
                </x-filament::section>
            </div>

            <div class="rp-iki">
                <x-filament::section heading="Hangi gün, hangi saat?">@include('filament.rapor.saatler', ['hours' => $report->hours(), 'weekdays' => $report->weekdays()])</x-filament::section>
                <div class="rp-dizi">
                    <x-filament::section heading="Ürün sayfasına nereden geçmişler?" description="Satın Al’a basmadan önce sitede açık olan sayfa">@include('filament.rapor.cubuk', ['rows' => $report->cameFrom(6), 'empty' => $soon])</x-filament::section>
                    <x-filament::section heading="Dil ve düğme">
                        <div class="rp-ayri">@include('filament.rapor.cubuk', ['rows' => $report->split('dil'), 'empty' => ''])</div>
                        <div class="rp-ayri">@include('filament.rapor.cubuk', ['rows' => $report->split('dugme'), 'empty' => 'Hangi düğmeye basıldığı yeni toplanmaya başladı.'])</div>
                    </x-filament::section>
                </div>
            </div>
        @endif

        @if ($funnel && $funnel['gelen'])
            <x-filament::section heading="Ziyaretten Dükkân’a yolculuk" :description="$funnel['baslangic'] ? $day($funnel['baslangic']).' gününden beri ölçülüyor; daha önceki günler burada yok.' : null">
                <ol class="rp-huni">
                    @foreach ([['Siteye geldi', $funnel['gelen']], ['Bir kitabın ya da setin sayfasına baktı', $funnel['bakan']], ['Satın Al’a basıp Dükkân’a gitti', $funnel['basan']]] as $i => [$name, $n])
                        <li><p><span>{{ $name }}</span><b>{{ $number($n) }} kişi</b><em>%{{ $number($n / $funnel['gelen'] * 100, $i && $n / $funnel['gelen'] < .1 ? 1 : 0) }}</em></p><i><u style="width:{{ max($n ? .5 : 0, round($n / $funnel['gelen'] * 100, 2)) }}%"></u></i></li>
                    @endforeach
                </ol>
            </x-filament::section>
        @endif

        @if (($open = $report->untouched())->isNotEmpty())
            <x-filament::section heading="Bakılıyor ama tıklanmıyor" description="Bu tarihlerde sayfası açılan, Satın Al’ına hiç basılmayan kitap ve setler">
                <ul class="rp-firsat">
                    @foreach ($open->take(8) as $o)
                        <li><a href="{{ $o['kitap'] ? BookResource::getUrl('edit', ['record' => $o['kitap']]) : BookSetResource::getUrl('edit', ['record' => $o['set']]) }}"><span class="rp-kapak">@if ($o['kapak'])<img src="{{ $o['kapak'] }}" alt="" loading="lazy">@endif</span><span><b>{{ $o['ad'] }}</b><small>{{ $number($o['bakan']) }} kişi baktı</small><small @class(['rp-durum', 'kapali' => ! $o['satilir']])>{{ $o['durum'] }}</small></span></a></li>
                    @endforeach
                </ul>
                @if ($open->count() > 8)<p class="rp-not">{{ $open->count() - 8 }} ürün daha var; hepsi Excel dosyasında.</p>@endif
            </x-filament::section>
        @endif
    </div>
    {{ $this->table }}
</x-filament-panels::page>
