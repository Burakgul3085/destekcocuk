@php
    use App\Support\Icons;
    use App\Support\Settings;
    use App\Support\Theme;
    $last = $sections->last()['renk'] ?? ($scene ? end($scene['sayfalar'])['renk']['yer'] : '#ffffff');
    $first = $scene['sayfalar'][0] ?? null;
    $classes = ['raf' => 'raf', 'seri' => 'seri', 'onizleme' => 'icine', 'setler' => 'setler', 'kisiler' => 'kisiler', 'blog' => 'blog', 'toplu' => 'toplu', 'bulten' => 'bulten', 'yazi' => 'yazibolum', 'boyama' => 'boyabolum'];
@endphp
<x-site @class(['ana', 'ustsuz' => $scene, 'koyu' => $first['koyu'] ?? false]) :style="'--fz:'.$last" :script="['resources/css/ana.css', 'resources/js/ana.js']">
    @if ($scene)
        <section @class(['sahne', 'tek' => count($scene['sayfalar']) === 1]) aria-label="{{ t('ana.sahne') }}" style="--n:{{ count($scene['sayfalar']) }};--zemin:{{ $first['renk']['orta'] }}">
            <div class="sabit">
                {{-- Sahne yüklenene kadar ilk karesi durur; hareket kapalıysa açık hâli --}}
                <picture class="ilk"><source media="(max-aspect-ratio:4/5)" srcset="{{ $scene['ilk']['dik-kapali'] }}"><source media="(max-aspect-ratio:3/2)" srcset="{{ $scene['ilk']['orta-kapali'] }}"><img src="{{ $scene['ilk']['genis-kapali'] }}" alt="" decoding="sync" fetchpriority="high"></picture>
                <script nonce="{{ Vite::cspNonce() }}">(() => { let v = null; try { v = localStorage.getItem('hareket'); } catch {} if (v === '0' || (v === null && matchMedia('(prefers-reduced-motion: reduce)').matches)) document.querySelectorAll('.ilk source, .ilk img').forEach((e) => { const k = e.matches('img') ? 'src' : 'srcset'; e[k] = e[k].replace('-kapali.', '-acik.'); }); })()</script>
                <canvas aria-hidden="true"></canvas>
                <div class="yazilar">
                    @foreach ($scene['sayfalar'] as $i => $page)
                        <div @class(['yazi', 'acik' => $i === 0])>
                            <{{ $i ? 'h2' : 'h1' }}>{{ $page['baslik'] }}</{{ $i ? 'h2' : 'h1' }}>
                            @if ($page['metin'])<p>{{ $page['metin'] }}</p>@endif
                            @if ($page['dugmeler'])
                                <p class="dugmeler">
                                    @foreach ($page['dugmeler'] as $button)
                                        @if (isset($button['git']))<button type="button" @class(['sdugme', 'ikinci' => $button['stil'] === 'acik']) data-git="{{ $button['git'] }}">{!! Icons::svg($button['ikon']) !!}<span>{{ $button['yazi'] }}</span>@if ($button['stil'] !== 'acik')<i>{!! Icons::svg('ok') !!}</i>@endif</button>
                                        @else<a @class(['sdugme', 'ikinci' => $button['stil'] === 'acik']) href="{{ $button['adres'] }}" @if ($button['dis']) target="_blank" rel="noopener" @endif>{!! Icons::svg($button['ikon']) !!}<span>{{ $button['yazi'] }}</span>@if ($button['stil'] !== 'acik')<i>{!! Icons::svg('ok') !!}</i>@endif</a>@endif
                                    @endforeach
                                </p>
                            @endif
                            @if ($page['yaslar'])
                                <ul class="yaskartlar">@foreach ($page['yaslar'] as $age)<li><a href="{{ $age['adres'] }}"><i><img src="{{ $age['agac'] }}" alt="" width="46" decoding="async"></i><span>{{ $age['ad'] }}</span></a></li>@endforeach</ul>
                            @endif
                            {{-- Sahnede tıklanan parçaların klavye ve ekran okuyucu için karşılığı --}}
                            @foreach (collect([...$page['parcalar'], ...$page['cevre']])->filter(fn ($p) => isset($p['href']))->unique('href')->reject(fn ($p) => in_array($p['href'], array_column($page['yaslar'], 'adres'), true)) as $piece)<a class="atlalink" href="{{ $piece['href'] }}">{{ $piece['ad'] }}</a>@endforeach
                        </div>
                    @endforeach
                </div>
                @if (count($scene['sayfalar']) > 1)
                    <nav class="ayrac jsli" aria-label="{{ t('ana.sayfalar') }}">@foreach ($scene['sayfalar'] as $i => $page)<button type="button" data-git="{{ $i }}" @if ($i === 0) aria-current="true" @endif><span>{{ $page['ad'] }}</span>{!! Icons::svg($page['simge']) !!}</button>@endforeach</nav>
                @endif
            </div>
        </section>
        <script type="application/json" id="sahne-veri">{!! Js::encode(['kapak' => $scene['kapak'], 'ordek' => $scene['ordek'], 'toz' => $scene['toz'], 'sayfalar' => array_map(fn ($p) => array_diff_key($p, ['baslik' => 0, 'metin' => 0, 'dugmeler' => 0, 'yaslar' => 0, 'simge' => 0]), $scene['sayfalar'])]) !!}</script>
    @else
        <h1 class="gizli">{{ Settings::get('site.name') }} – {{ Settings::text('site.slogan') }}</h1>
    @endif
    @foreach ($sections as $i => $b)
        <section @class(['bolum', $classes[$b['tur']], 'ilkbolum' => ! $scene && ! $i, 'ters' => ($b['bolum']->data['ters'] ?? false), 'gorselsiz' => $b['tur'] === 'yazi' && ! $b['gorsel']]) id="bolum-{{ $b['bolum']->id }}" style="--r:{{ $b['renk'] }};--ru:{{ Theme::textOn($b['renk']) }}@if ($b['tur'] === 'onizleme');{{ Theme::toneCss($b['book']->tones($b['edition'])) }}@endif">
            @if ($scene || $i)<x-kesikler/>@endif
            <x-dynamic-component :component="'bolum.'.$b['tur']" :b="$b"/>
        </section>
    @endforeach
</x-site>
