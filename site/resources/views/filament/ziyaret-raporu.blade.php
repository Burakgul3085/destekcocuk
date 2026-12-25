@php
    use App\Filament\Pages\ClickReportPage;
    use App\Filament\Resources\Redirects\RedirectResource;
    use App\Support\VisitReport;
    use Filament\Support\Icons\Heroicon;
    $report = $this->report;
    $t = $report->totals();
    $number = fn ($n, $d = 0) => number_format($n, $d, ',', '.');
    $day = fn ($d) => $d->locale('tr')->isoFormat('D MMMM YYYY');
    $diff = $t['ziyaretci'] - $t['onceki'];
    $previous = $report->previous();
    $daily = $report->daily();
    $charts = ['visitors' => ['Ziyaretçi', 'ziyaretçi'], 'views' => ['Sayfa görüntüleme', 'görüntüleme']];
    $peak = $report->series()->sortByDesc('sayi')->first();
    $soon = 'Bu bilgi yeni toplanmaya başladı. Ziyaret geldikçe burası dolacak.';
    $results = $report->results();
    $live = $report->pages()->where('silindi', false)->sortByDesc('ziyaretci');
    $icons = ['artti' => Heroicon::OutlinedArrowTrendingUp, 'azaldi' => Heroicon::OutlinedArrowTrendingDown, 'ayni' => Heroicon::OutlinedMinus, 'yildiz' => Heroicon::OutlinedTrophy, 'saat' => Heroicon::OutlinedClock, 'yol' => Heroicon::OutlinedMap, 'firsat' => Heroicon::OutlinedLightBulb, 'uyari' => Heroicon::OutlinedExclamationTriangle, 'bilgi' => Heroicon::OutlinedInformationCircle];
@endphp
<x-filament-panels::page>
    @vite(['resources/css/panel.css', 'resources/css/rapor.css'])
    <div class="dc rp">
        <div class="rp-bar">
            @include('filament.aralik')
            <p>{{ $day($report->from) }} – {{ $day($report->to) }} <span>Karşılaştırılan önceki dönem: {{ $day($previous->from) }} – {{ $day($previous->to) }}</span>
                @if ($start = $report->started())<span>Kalma süresi, gezilen sayfa sayısı, saatler, giriş sayfaları ve aramalar {{ $day($start) }} gününden beri ölçülüyor.</span>@endif
            </p>
        </div>

        <dl class="rp-kartlar">
            <div class="rp-ana">
                <dt>Ziyaretçi</dt>
                <dd>{{ $number($t['ziyaretci']) }}</dd>
                <small>
                    @if ($diff !== 0)<span class="rp-fark" data-yon="{{ $diff > 0 ? 'artti' : 'azaldi' }}">{{ \Filament\Support\generate_icon_html($diff > 0 ? Heroicon::ArrowUp : Heroicon::ArrowDown) }}{{ $number(abs($diff)) }} {{ $diff > 0 ? 'fazla' : 'az' }}@if ($t['onceki']), %{{ $number(abs($diff) / $t['onceki'] * 100) }}@endif</span> önceki döneme göre @else Önceki dönemle aynı @endif
                </small>
            </div>
            <div><dt>Sayfa görüntüleme</dt><dd>{{ $number($t['goruntuleme']) }}</dd><small>Önceki dönemde {{ $number($t['onceki_goruntuleme']) }}</small></div>
            <div><dt>Kişi başına görüntüleme</dt><dd>{{ $t['ziyaretci'] ? $number($t['goruntuleme'] / $t['ziyaretci'], 1) : '–' }}</dd><small>Aynı sayfayı yeniden açmak da sayılır</small></div>
            <div><dt>Günlük ortalama</dt><dd>{{ $number($t['ziyaretci'] / $report->days(), 1) }}</dd><small>{{ $t['ziyaretci'] ? ($daily ? 'En yoğun gün' : 'En yoğun ay').': '.$peak['kisa'].', '.$number($peak['sayi']).' kişi' : $report->days().' gün' }}</small></div>
            <div><dt>Bir sayfada kalma</dt><dd>{{ VisitReport::time($t['sure']) }}</dd><small>{{ $t['sure'] === null ? 'Yeni ölçülüyor, ziyaret geldikçe dolacak' : 'Ortalama, sayfa açıkken' }}</small></div>
            <div><dt>Tek sayfa bakıp çıkan</dt><dd>{{ $t['tek'] === null ? '–' : '%'.$number($t['tek']) }}</dd><small>{{ $t['tek'] === null ? 'Yeni ölçülüyor, ziyaret geldikçe dolacak' : 'O gün başka sayfa açmayanlar' }}</small></div>
            <div><dt>Satın Al tıklaması</dt><dd>{{ $number($results[0]['sayi']) }}</dd><small><a class="rp-yol" href="{{ ClickReportPage::getUrl(['bas' => $this->from, 'son' => $this->to]) }}">Satın Al raporunu aç</a></small></div>
        </dl>

        @if ($findings = $report->findings())
            <x-filament::section heading="Bu rakamlar ne söylüyor?">
                <ul class="rp-bulgu">
                    @foreach ($findings as $f)<li data-tur="{{ $f['tur'] }}"><i aria-hidden="true">{{ \Filament\Support\generate_icon_html($icons[$f['tur']]) }}</i><div><b>{{ $f['baslik'] }}</b><p>{{ $f['metin'] }}</p></div></li>@endforeach
                </ul>
            </x-filament::section>
        @endif

        @if ($t['goruntuleme'] === 0)
            <x-filament::section><p class="rp-hic"><b>Bu tarihlerde ziyaret yok</b>Daha uzun bir aralık seçin. Yöneticilerin kendi gezintisi ve arama motorları sayılmaz.</p></x-filament::section>
        @else
            <x-filament::section :heading="$daily ? 'Günlere göre' : 'Aylara göre'">
                <x-slot name="afterHeader">
                    @if ($daily)<p class="rp-lejant"><span><i></i>Bu dönem</span><span><i class="once"></i>Önceki dönem</span></p>@endif
                </x-slot>
                <div x-data="{ s: 'visitors' }">
                    <div class="rp-sekme" role="group" aria-label="Neyi göster">@foreach ($charts as $k => [$name])<button type="button" x-on:click="s = '{{ $k }}'" x-bind:aria-pressed="s === '{{ $k }}'">{{ $name }}</button>@endforeach</div>
                    @foreach ($charts as $k => [$name, $unit])
                        @php
                            $series = $report->series($k);
                            $before = $daily ? $previous->series($k) : null;
                        @endphp
                        <div x-show="s === '{{ $k }}'" @if ($k !== 'visitors') x-cloak @endif>
                            @include('filament.rapor.cizgi', ['label' => ($daily ? 'Günlere göre ' : 'Aylara göre ').$unit])
                            <details><summary>Tablo olarak göster</summary>
                                <div class="dc-tablo"><table><thead><tr><th>Tarih</th><th>{{ $name }}</th>@if ($before)<th>Önceki dönem</th>@endif</tr></thead><tbody>@foreach ($series as $i => $s)<tr><td>{{ $s['ad'] }}</td><td>{{ $number($s['sayi']) }}</td>@if ($before)<td>{{ $number($before[$i]['sayi']) }}</td>@endif</tr>@endforeach</tbody></table></div>
                            </details>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>

            <div class="rp-uc">
                <x-filament::section heading="Siteye hangi yoldan geldiler?" description="Doğrudan: adresi yazan ya da kaynağını söylemeyen uygulamalardan gelenler">@include('filament.rapor.halka', ['rows' => $report->channels(), 'unit' => 'ziyaretçi', 'colors' => ['Arama motoru' => 1, 'Doğrudan' => 2, 'Grubun siteleri' => 3, 'Başka siteler' => 4, 'Sosyal medya' => 5, 'Yapay zekâ' => 0], 'empty' => $soon])</x-filament::section>
                <x-filament::section heading="Hangi cihazla?" description="O gün siteyi ilk açtıkları cihaz">@include('filament.rapor.halka', ['rows' => $report->split('cihaz'), 'unit' => 'ziyaretçi', 'colors' => ['Telefon' => 1, 'Bilgisayar' => 2, 'Tablet' => 3], 'empty' => $soon])</x-filament::section>
                <x-filament::section heading="Kaç sayfa gezdiler?" description="Bir günde baktıkları ayrı sayfa sayısı">@include('filament.rapor.halka', ['rows' => $report->depth(), 'unit' => 'ziyaretçi', 'colors' => ['Yalnız 1 sayfa' => 2, '2–3 sayfa' => 4, '4–7 sayfa' => 1, '8 ve daha çok' => 3], 'empty' => $soon])</x-filament::section>
            </div>

            <div class="rp-iki">
                <x-filament::section heading="En çok neye baktılar?">
                    <div x-data="{ s: 'kitap' }">
                        <div class="rp-sekme" role="group" aria-label="Ne gösterilsin">@foreach (['kitap' => 'Kitap', 'yazi' => 'Blog', 'kisi' => 'Yazar, çizer', 'sayfa' => 'Site sayfası'] as $k => $name)<button type="button" x-on:click="s = '{{ $k }}'" x-bind:aria-pressed="s === '{{ $k }}'">{{ $name }}</button>@endforeach</div>
                        @foreach (['kitap', 'yazi', 'kisi', 'sayfa'] as $k)
                            @php
                                $rows = $live->where('tur', $k)->take(8);
                                $all = max(1, $t['ziyaretci']);
                                $rows = ($k === 'sayfa' ? $rows : VisitReport::withPictures($rows))->map(fn ($p) => ['ad' => $p['ad'], 'sayi' => $p['ziyaretci'], 'pay' => $p['ziyaretci'] / $all * 100] + ($k === 'sayfa' ? [] : ['kapak' => $p['kapak']]))->values();
                            @endphp
                            <div x-show="s === '{{ $k }}'" @if ($k !== 'kitap') x-cloak @endif>@include('filament.rapor.cubuk', ['empty' => 'Bu tarihlerde bakan olmamış.'])</div>
                        @endforeach
                    </div>
                    <p class="rp-not">Yüzde, bütün ziyaretçilerin ne kadarının baktığını gösterir. Bir kişi birden çok sayfaya baktığı için toplamı 100’ü geçebilir.</p>
                </x-filament::section>
                <div class="rp-dizi">
                    <x-filament::section heading="Hangi siteden geldiler?">@include('filament.rapor.cubuk', ['rows' => $report->split('kaynak'), 'empty' => $soon])</x-filament::section>
                    <x-filament::section heading="Hangi dilde?" description="O gün ilk açtıkları sayfaya göre">@include('filament.rapor.cubuk', ['rows' => $report->split('dil'), 'empty' => $soon])</x-filament::section>
                </div>
            </div>

            <div class="rp-iki">
                <x-filament::section heading="Hangi gün, hangi saat?">@include('filament.rapor.saatler', ['hours' => $report->hours(), 'weekdays' => $report->weekdays(), 'unit' => 'ziyaretçi'])</x-filament::section>
                <div class="rp-dizi">
                    <x-filament::section heading="Siteye ilk hangi sayfadan girdiler?" description="O gün açtıkları ilk sayfa">@include('filament.rapor.cubuk', ['rows' => $report->landings(6), 'empty' => $soon])</x-filament::section>
                    <x-filament::section heading="Site içinde nereden nereye geçtiler?" description="En çok izlenen yollar">@include('filament.rapor.cubuk', ['rows' => $report->paths(5), 'empty' => $soon])</x-filament::section>
                </div>
            </div>

            <div class="rp-iki">
                <x-filament::section heading="Sitede ne aradılar?" description="Arama kutusunda Enter’a basılan sözler">
                    @if (($rows = $report->searches())->isEmpty())<p class="rp-bos">Bu tarihlerde arama sayılmamış.</p>@else
                        <ol class="rp-liste">@foreach ($rows as $r)<li><span>{{ $r['ad'] }}</span><em @class(['yok' => ! $r['bulundu']])>{{ $r['bulundu'] ? 'Bulundu' : 'Sonuç yok' }}</em><b>{{ $number($r['sayi']) }}</b></li>@endforeach</ol>
                    @endif
                </x-filament::section>
                <x-filament::section heading="Hangi adresler bulunamadı?" description="Açılmak istenen ama sitede olmayan sayfalar">
                    @if (($rows = $report->missing())->isEmpty())<p class="rp-bos">Bu tarihlerde bulunamayan adres yok.</p>@else
                        <ol class="rp-liste">@foreach ($rows as $r)<li><span>{{ $r['ad'] }}</span><em @class(['yok' => ! $r['duzeldi']])>{{ $r['duzeldi'] ? 'Düzeltildi' : 'Açılmıyor' }}</em><b>{{ $number($r['sayi']) }}</b></li>@endforeach</ol>
                        @if ($rows->contains('duzeldi', false))<p class="rp-not"><a class="rp-yol" href="{{ RedirectResource::getUrl() }}">Taşınan adresler bölümünden</a> bu adresleri doğru sayfaya gönderebilirsiniz.</p>@endif
                    @endif
                </x-filament::section>
            </div>

            <x-filament::section heading="Ziyaretler neye dönüştü?">
                <dl class="rp-sonuc">@foreach ($results as $r)<div><dt>{{ $r['ad'] }}</dt><dd>{{ $number($r['sayi']) }}</dd><small>Önceki dönemde {{ $number($r['onceki']) }}</small></div>@endforeach</dl>
            </x-filament::section>
        @endif
    </div>
    {{ $this->table }}
</x-filament-panels::page>
