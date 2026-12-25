@php
    use App\Filament\Pages\ClickReportPage;
    use App\Filament\Pages\Prices;
    use App\Filament\Pages\VisitReportPage;
    use App\Filament\Resources\ActivityLogs\ActivityLogResource;
    use App\Filament\Resources\Books\BookResource;
    use App\Filament\Resources\Posts\PostResource;
    use App\Support\ActivityReader;
    use Filament\Support\Icons\Heroicon;
    use function Filament\Support\generate_icon_html;
    $s = $this->summary;
    $number = fn ($n) => number_format($n, 0, ',', '.');
    $today = $s->today();
    $tasks = $s->tasks();
    $cards = $s->cards();
    $quiet = ! $cards[1]['sayi'] && ! $cards[2]['sayi']; // bu dönemde ne ziyaret ne tıklama var
    $top = $s->topBooks();
    $full = $s->completeness();
    $activity = $s->activity();
    $charts = ['z' => ['Ziyaretçi', 'ziyaretçi', $cards[0]['seri'], $s->visits->previous()->series()], 'g' => ['Sayfa görüntüleme', 'görüntüleme', $cards[1]['seri'], $s->visits->previous()->series('views')], 't' => ['Satın Al', 'tıklama', $cards[2]['seri'], $s->clicks->previous()->series()]];
    $period = $this::PERIODS[$s->days];
@endphp
<x-filament-panels::page>
    @vite(['resources/css/panel.css', 'resources/css/rapor.css'])
    <div class="dc rp">
        <section class="ap-ust">
            <div class="ap-soz">
                <p>{{ now()->locale('tr')->isoFormat('D MMMM YYYY, dddd') }}</p>
                <h1>{{ $s->greeting() }}</h1>
                <dl>
                    <div><dd>{{ $number($today['ziyaretci']) }}</dd><dt>bugünkü ziyaretçi</dt></div>
                    <div><dd>{{ $number($today['tiklama']) }}</dd><dt>bugünkü Satın Al</dt></div>
                    <div><dd>{{ $number($today['gelen']) }}</dd><dt>bugün okurdan gelen</dt></div>
                </dl>
                <nav aria-label="Sık yapılanlar">
                    <a href="{{ BookResource::getUrl('create') }}">{{ generate_icon_html(Heroicon::Plus) }}Kitap ekle</a>
                    <a href="{{ PostResource::getUrl('create') }}">{{ generate_icon_html(Heroicon::Plus) }}Blog yazısı ekle</a>
                    <a href="{{ Prices::getUrl() }}">{{ generate_icon_html(Heroicon::OutlinedBanknotes) }}Fiyat ve stok</a>
                </nav>
            </div>
            @if (($shelf = $s->shelf())->isNotEmpty())
                <div class="ap-raf">
                    <ul>@foreach ($shelf as $b)<li><a href="{{ $b['url'] }}" title="{{ $b['ad'] }}"><img src="{{ $b['kapak'] }}" alt="{{ $b['ad'] }}"></a></li>@endforeach</ul>
                    <p>Son eklenen kitaplar</p>
                </div>
            @endif
        </section>

        <div class="ap-donem">
            <h2>Sitede neler oluyor?</h2>
            <div class="rp-sekme" role="group" aria-label="Dönem">@foreach ($this::PERIODS as $d => $name)<button type="button" wire:click="period({{ $d }})" aria-pressed="{{ $d === $s->days ? 'true' : 'false' }}">{{ $name }}</button>@endforeach</div>
        </div>

        <ul class="ap-kartlar">
            @foreach ($cards as $c)
                @php
                    $diff = $c['sayi'] - $c['onceki'];
                @endphp
                <li>
                    <p><i aria-hidden="true">{{ generate_icon_html($c['simge']) }}</i>@if ($c['url'])<a href="{{ $c['url'] }}">{{ $c['ad'] }}</a>@else<span>{{ $c['ad'] }}</span>@endif</p>
                    <b>{{ $number($c['sayi']) }}</b>
                    @include('filament.rapor.kivilcim', ['series' => $c['seri']])
                    <small>@if ($diff)<span class="rp-fark" data-yon="{{ $diff > 0 ? 'artti' : 'azaldi' }}">{{ generate_icon_html($diff > 0 ? Heroicon::ArrowUp : Heroicon::ArrowDown) }}{{ $number(abs($diff)) }} {{ $diff > 0 ? 'fazla' : 'az' }}</span> önceki döneme göre @else Önceki dönemle aynı @endif</small>
                </li>
            @endforeach
        </ul>

        <div @class(['ap-genis' => ! $quiet, 'ap-sakin' => $quiet])>
            <x-filament::section heading="Günlere göre" :description="$period">
                <x-slot name="afterHeader">@if (! $quiet)<p class="rp-lejant"><span><i></i>Bu dönem</span><span><i class="once"></i>Önceki dönem</span></p>@endif</x-slot>
                @if ($quiet)
                    <p class="rp-hic"><b>Bu dönemde henüz ziyaret yok</b>Site gezildikçe grafik burada çizilir. Yöneticilerin kendi gezintisi sayılmaz.</p>
                @else
                    <div x-data="{ s: 'z' }">
                        <div class="rp-sekme" role="group" aria-label="Neyi göster">@foreach ($charts as $k => $c)<button type="button" x-on:click="s = '{{ $k }}'" x-bind:aria-pressed="s === '{{ $k }}'">{{ $c[0] }}</button>@endforeach</div>
                        @foreach ($charts as $k => [$name, $unit, $series, $before])<div x-show="s === '{{ $k }}'" @if ($k !== 'z') x-cloak @endif>@include('filament.rapor.cizgi', ['label' => "Günlere göre {$unit}. Sayıların tablosu raporlarda"])</div>@endforeach
                    </div>
                    <p class="rp-not"><a class="rp-yol" href="{{ VisitReportPage::getUrl() }}">Ziyaret raporu</a> ve <a class="rp-yol" href="{{ ClickReportPage::getUrl() }}">Satın Al raporu</a> bütün ayrıntıları gösterir.</p>
                @endif
            </x-filament::section>

            <x-filament::section heading="Sizi bekleyen işler">
                @if ($tasks['isler'])
                    <ul class="ap-isler">
                        @foreach ($tasks['isler'] as $t)
                            <li @class(['acil' => $t['acil']])><i aria-hidden="true">{{ generate_icon_html($t['simge']) }}</i><div>@if ($t['url'])<a href="{{ $t['url'] }}">{{ $t['ad'] }}</a>@else<b>{{ $t['ad'] }}</b>@endif<p>{{ $t['not'] }}</p></div>@if ($t['sayi'])<strong>{{ $number($t['sayi']) }}</strong>@endif</li>
                        @endforeach
                    </ul>
                @else
                    <p class="rp-hic"><b>Bekleyen iş yok</b>Her şey yolunda.</p>
                @endif
                @if ($tasks['tamam'])<ul class="ap-tamam" aria-label="Tamam olanlar">@foreach ($tasks['tamam'] as $name)<li>{{ generate_icon_html(Heroicon::Check) }}{{ $name }}</li>@endforeach</ul>@endif
            </x-filament::section>
        </div>

        <div class="rp-iki">
            @if ($top->isNotEmpty())
                <x-filament::section heading="En çok bakılan kitaplar" :description="$period">@include('filament.rapor.cubuk', ['rows' => $top, 'empty' => ''])</x-filament::section>
            @else
                <x-filament::section heading="Son eklenen kitaplar" description="Kitap sayfaları gezildikçe burada en çok bakılanlar sıralanır">
                    @if (($new = $s->newest(6))->isEmpty())<p class="rp-bos">Henüz yayında kitap yok.</p>@else
                        <ul class="ap-yeni">@foreach ($new as $b)<li><a href="{{ $b['url'] }}"><span class="rp-kapak">@if ($b['kapak'])<img src="{{ $b['kapak'] }}" alt="" loading="lazy">@endif</span><span><b>{{ $b['ad'] }}</b><small>{{ $b['alt'] }}</small></span></a></li>@endforeach</ul>
                    @endif
                </x-filament::section>
            @endif
            <x-filament::section heading="Kitap bilgileri ne kadar tam?" :description="'Sitedeki '.$full['toplam'].' baskı'">
                @if ($full['toplam'] === 0)<p class="rp-bos">Henüz yayında kitap yok.</p>@else
                    <ul class="ap-tam">
                        @foreach ($full['satirlar'] as $r)
                            <li><p><span>{{ $r['ad'] }}</span><b>{{ $r['sayi'] }} / {{ $full['toplam'] }}</b></p><i><u style="width:{{ round($r['sayi'] / $full['toplam'] * 100, 1) }}%"></u></i>
                                @if ($r['eksik']->isNotEmpty())<small>Eksik: @foreach ($r['eksik']->take(3) as $b)<a href="{{ $b['url'] }}">{{ $b['ad'] }}</a>{{ $loop->last ? '' : ', ' }}@endforeach{{ $r['eksik']->count() > 3 ? ' ve '.($r['eksik']->count() - 3).' kitap daha' : '' }}</small>@endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-filament::section>
        </div>

        <div class="rp-uc">
            <x-filament::section heading="Kitaplar satışta mı?">@include('filament.rapor.halka', ['rows' => $s->stock(), 'unit' => 'baskı', 'colors' => ['Satışta' => 1, 'Ön siparişte' => 2, 'Tükendi' => 4], 'empty' => 'Henüz yayında kitap yok.'])</x-filament::section>
            <x-filament::section heading="Hangi yaşa kaç kitap var?" description="Bir kitap iki yaş grubuna girebilir">@include('filament.rapor.cubuk', ['rows' => $s->ages(), 'empty' => 'Henüz yaş grubu yok.'])</x-filament::section>
            <x-filament::section heading="Siteye hangi yoldan geldiler?" :description="$period">@include('filament.rapor.halka', ['rows' => $s->visits->channels(), 'unit' => 'ziyaretçi', 'colors' => ['Arama motoru' => 1, 'Doğrudan' => 2, 'Grubun siteleri' => 3, 'Başka siteler' => 4, 'Sosyal medya' => 5, 'Yapay zekâ' => 0], 'empty' => 'Ziyaretçi geldikçe Google’dan mı, sosyal medyadan mı geldikleri burada görünür.'])</x-filament::section>
        </div>

        <div @class(['rp-iki' => $activity !== null])>
            <x-filament::section heading="Sitedeki içerik">
                <ul class="ap-icerik">@foreach ($s->contents() as $c)<li><a href="{{ $c['url'] }}"><i aria-hidden="true">{{ generate_icon_html($c['simge']) }}</i><span><b>{{ $number($c['sayi']) }}</b> {{ $c['ad'] }}<small>{{ $c['not'] }}</small></span></a></li>@endforeach</ul>
            </x-filament::section>
            @if ($activity !== null)
                <x-filament::section heading="Son işlemler">
                    <x-slot name="afterHeader"><x-filament::link :href="ActivityLogResource::getUrl()">Günlüğü aç</x-filament::link></x-slot>
                    @if ($activity->isEmpty())<p class="rp-bos">Henüz bir işlem yapılmamış.</p>@else
                        <ul class="ap-gunluk">
                            @foreach ($activity as $log)
                                @php
                                    $badge = ActivityReader::badge($log->user_name);
                                    $event = ActivityReader::EVENTS[$log->event] ?? [$log->event, 'giris', Heroicon::InformationCircle];
                                @endphp
                                <li><span class="gl-kim" data-ton="{{ $badge['ton'] }}" aria-hidden="true">{{ $badge['harf'] }}<i data-tur="{{ $event[1] }}">{{ generate_icon_html($event[2]) }}</i></span><p>{{ \Illuminate\Support\Str::limit(ActivityReader::what($log), 140) }}<small>{{ $log->user_name }}, {{ ActivityReader::moment($log->created_at) }}</small></p></li>
                            @endforeach
                        </ul>
                    @endif
                </x-filament::section>
            @endif
        </div>
    </div>
</x-filament-panels::page>
