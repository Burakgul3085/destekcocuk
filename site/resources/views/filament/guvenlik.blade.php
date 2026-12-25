@php
    use App\Filament\Resources\ActivityLogs\ActivityLogResource;
    use App\Support\Shield;
    use App\Support\ShieldReport;
    use Filament\Support\Icons\Heroicon;
    $number = fn ($n) => number_format($n, 0, ',', '.');
    [$day, $week, $month] = [$report->lastDay(), $report->days(7), $report->days(30)];
    $logins = $report->lastDay('giris');
    $checks = $report->checks();
    $open = collect($checks)->where('durum', 'uyari')->count();
    $alarm = $logins >= ShieldReport::LOGIN_ALARM;
    $series = $report->series();
    $kinds = $report->kinds();
    $icons = ['iyi' => Heroicon::OutlinedCheckCircle, 'uyari' => Heroicon::OutlinedExclamationTriangle, 'bilgi' => Heroicon::OutlinedInformationCircle];
@endphp
<x-filament-panels::page>
    @vite(['resources/css/panel.css', 'resources/css/rapor.css'])
    <div class="dc rp">
        <div class="gv-durum" data-durum="{{ $alarm || $open ? 'uyari' : 'iyi' }}">
            <i aria-hidden="true">{{ \Filament\Support\generate_icon_html($alarm || $open ? Heroicon::OutlinedShieldExclamation : Heroicon::OutlinedShieldCheck) }}</i>
            <div>
                @if ($alarm)
                    <h2>Biri panele girmeye çalışıyor olabilir</h2>
                    <p>Son 24 saatte {{ $number($logins) }} hatalı giriş oldu. Hiçbiri içeri giremedi. Şifrenizi kimseyle paylaşmayın; tanımadığınız bir giriş var mı diye <a href="{{ ActivityLogResource::getUrl('index', ['tab' => 'giris']) }}">işlem günlüğündeki girişlere</a> bakın.</p>
                @elseif ($open)
                    <h2>Tamamlanması gereken {{ $open }} önlem var</h2>
                    <p>Aşağıdaki kontrol listesinde işaretli.</p>
                @else
                    <h2>Yapmanız gereken bir şey yok</h2>
                    <p>{{ $day ? 'Aşağıdaki denemelerin hepsi geri çevrildi.' : 'Son 24 saatte şüpheli bir deneme olmadı.' }}</p>
                @endif
            </div>
        </div>

        <dl class="gv-sayilar">
            <div><dt>Son 24 saat</dt><dd>{{ $number($day) }}</dd></div>
            <div><dt>Son 7 gün</dt><dd>{{ $number($week) }}</dd></div>
            <div><dt>Son 30 gün</dt><dd>{{ $number($month) }}</dd></div>
            <div><dt>Hatalı giriş, son 24 saat</dt><dd>{{ $number($logins) }}</dd></div>
        </dl>

        <x-filament::section heading="Güvenlik kontrol listesi">
            <ul class="gv-liste">
                @foreach ($checks as $c)
                    <li data-durum="{{ $c['durum'] }}"><i aria-hidden="true">{{ \Filament\Support\generate_icon_html($icons[$c['durum']]) }}</i><div><b>{{ $c['ad'] }}</b><p>{{ $c['not'] }}</p></div>@if ($c['url'])<a href="{{ $c['url'] }}">Yöneticileri aç</a>@endif</li>
                @endforeach
            </ul>
        </x-filament::section>

        <x-filament::section heading="Neler denendi, site ne yaptı?" description="İnternetteki her siteyi gün boyu robotlar yoklar; burada sayı görmeniz olağandır.">
            <table class="gv-tablo">
                <thead><tr><th scope="col">Deneme</th><th scope="col">24 saat</th><th scope="col">30 gün</th></tr></thead>
                <tbody>
                    @foreach ($kinds as $k)
                        <tr @class(['sifir' => ! $k['ay']])><th scope="row">{{ $k['ad'] }}<small>{{ $k['ne'] }}</small></th><td>{{ $number($k['gun']) }}</td><td>{{ $number($k['ay']) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </x-filament::section>

        @if ($month)
            <x-filament::section heading="Son 30 gün">
                @include('filament.rapor.cizgi', ['label' => 'Günlere göre şüpheli deneme', 'unit' => 'deneme'])
                <details><summary>Tablo olarak göster</summary>
                    <table class="gv-tablo"><thead><tr><th scope="col">Gün</th><th scope="col">Deneme</th></tr></thead><tbody>@foreach ($series->reverse() as $s)<tr><th scope="row">{{ $s['ad'] }}</th><td>{{ $number($s['sayi']) }}</td></tr>@endforeach</tbody></table>
                </details>
            </x-filament::section>
        @endif

        <p class="rp-not">Deneyenin kim olduğu, adresi ya da ne yazdığı saklanmaz; yalnız günü, saati ve türü sayılır. Sayılar {{ Shield::DAYS }} gün sonra silinir. Aynı yerden art arda gelen denemeler dakikada bir kez sayılır, hatalı girişlerin ise hepsi sayılır.</p>
    </div>
</x-filament-panels::page>
