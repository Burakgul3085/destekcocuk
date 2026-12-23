@php
    use App\Support\Contact;
    use App\Support\Hours;
    use App\Support\Icons;
    use App\Support\Menus;
    use App\Support\Settings;
    use App\Support\Theme;
    $title = Settings::text('contact.title') ?: t('menu.contact');
    $social = Menus::social();
    $map = Contact::showMap();
    $hours = Hours::data();
    $cards = collect([
        ...array_map(fn ($p) => ['tur' => 'telefon', 'ad' => $p['ad'] ?: t('iletisim.telefon'), 'yazi' => e($p['no']), 'not' => t('iletisim.ara'), 'adres' => $p['adres'], 'kopya' => $p['no']], $info['telefonlar']),
        ...($info['whatsapp'] ? [['tur' => 'whatsapp', 'ad' => 'WhatsApp', 'yazi' => e(t('iletisim.whatsapp')), 'not' => t('iletisim.whatsapp_not'), 'adres' => $info['whatsapp'], 'dis' => true]] : []),
        ...array_map(fn ($m) => ['tur' => 'eposta', 'ad' => $m['ad'] ?: t('iletisim.eposta'), 'yazi' => str_replace('@', '<wbr>@', e($m['adres'])), 'not' => t('iletisim.yaz'), 'adres' => "mailto:{$m['adres']}", 'kopya' => $m['adres']], $info['epostalar']),
        ...($info['saatler'] ? [['tur' => 'saat', 'ad' => t('iletisim.saat'), 'yazi' => nl2br(e($info['saatler']))]] : []),
    ]);
    $n = $cards->count();
    $sent = $form && request()->query('form') === "alindi-{$form->id}"; // JavaScript kapalıyken gönderildiyse
@endphp
<x-site :title="$title" :description="Settings::text('contact.text')" class="iletisimsayfa" :style="Theme::toneCss(Theme::tones(Theme::color('sea')))" script="resources/js/iletisim.js">
    <section @class(['postane', 'formsuz' => ! $form])>
        <img class="pbulut p1" src="/gorsel/sahne/bulut1.webp" alt="" width="640" height="265"><img class="pbulut p2" src="/gorsel/sahne/bulut2.webp" alt="" width="640" height="265">
        <header class="postabas">
            <h1>{{ $title }}</h1>
            @if (Settings::text('contact.text'))<p class="bolumyazi">{!! nl2br(e(Settings::text('contact.text'))) !!}</p>@endif
        </header>
        @if ($n)
            <ul class="pullar" style="--n:{{ $n <= 4 ? $n : ($n % 3 === 0 || $n === 5 ? 3 : 4) }}">
                @foreach ($cards as $c)
                    <li class="pul" data-tur="{{ $c['tur'] }}">
                        <span class="ikon">{!! Icons::svg($c['tur']) !!}</span>
                        <div>
                            <small>{{ $c['ad'] }}</small>
                            @if ($c['adres'] ?? null)
                                <a href="{{ $c['adres'] }}" @if ($c['dis'] ?? false) target="_blank" rel="noopener" @endif><b>{!! $c['yazi'] !!}</b></a><i>{{ $c['not'] }}</i>
                            @else
                                <b class="saatler">{!! $c['yazi'] !!}</b>
                                @if ($hours)
                                    <p class="durum" data-saat="{{ json_encode($hours) }}" data-acik="{{ t('iletisim.acik') }}" data-kapali="{{ t('iletisim.kapali') }}" data-kapanis="{{ t('iletisim.kapanis') }}" data-acilis="{{ t('iletisim.acilis') }}" data-bugun="{{ t('iletisim.bugun') }}" data-yarin="{{ t('iletisim.yarin') }}" hidden><span></span><i></i></p>
                                @endif
                            @endif
                        </div>
                        @if ($c['kopya'] ?? null)<button type="button" class="kopya jsli" data-kopya="{{ $c['kopya'] }}" aria-label="{{ str_replace(':ne', $c['kopya'], t('iletisim.kopyala')) }}" data-tamam="{{ t('iletisim.kopyalandi') }}">{!! Icons::svg('kopya') !!}{!! Icons::svg('tamam') !!}</button>@endif
                    </li>
                @endforeach
            </ul>
        @endif
        <div class="postaorta">
            @if ($form)<x-form :form="$form" :buttons="true" class="mektup"/>@endif
            <div @class(['posta', 'gitti' => $sent]) data-posta>
                <img class="postabalon" src="/gorsel/sahne/balon.webp" alt="" width="420" height="560" loading="lazy">
                <div class="postayer">
                    <img class="posta1" src="/gorsel/posta/kutu.webp" alt="" width="900" height="900"><img class="posta2" src="/gorsel/posta/kutu-bayrak.webp" alt="" width="900" height="900" loading="lazy">
                    <p class="vakvakder" aria-hidden="true" data-bos="{{ t('iletisim.vakvak') }}" data-yazan="{{ t('iletisim.vakvak_yaz') }}" data-tam="{{ t('iletisim.vakvak_tam') }}" data-gitti="{{ t('iletisim.vakvak_gitti') }}">{{ t(match (true) { $sent => 'iletisim.vakvak_gitti', (bool) $form => 'iletisim.vakvak', default => 'iletisim.vakvak_formsuz' }) }}</p>
                    <button type="button" class="postaselam" aria-label="{{ t('iletisim.selam') }}"></button>
                </div>
                <canvas aria-hidden="true"></canvas>
            </div>
        </div>
        <img class="tepe" src="/gorsel/sahne/tepe1.webp" alt="" width="1800" height="460">
    </section>
    @if ($info['adresler'] || $social)
        <section @class(['ziyaret', 'adressiz' => ! $info['adresler']]) id="harita" aria-label="{{ $info['adresler'] ? t('iletisim.ziyaret') : t('iletisim.takip') }}">
            @if ($info['adresler'])<h2>{{ t('iletisim.ziyaret') }}</h2>@endif
            @if ($social)
                <div class="takip"><h3>{{ t('iletisim.takip') }}</h3><x-sosyal :links="$social"/></div>
            @endif
            @foreach ($info['adresler'] as $a)
                <div class="harita">
                    <div class="haritaalan" @if ($map) data-harita="{{ $a['gom'] }}" data-baslik="{{ $a['ad'] ?: t('iletisim.adres') }}" @endif>
                        @if ($a['gorsel'])
                            <img class="haritaresim" src="{{ $a['gorsel']->url(1600) }}" alt="{{ $a['gorsel']->localized('alt') ?: t('iletisim.harita') }}" width="{{ $a['gorsel']->width }}" height="{{ $a['gorsel']->height }}" loading="lazy">
                        @else
                            <img class="haritaresim cizim" src="/gorsel/posta/kasaba-harita.webp" alt="" width="1800" height="720" loading="lazy"><b class="igne" aria-hidden="true"></b>
                        @endif
                        @if ($map)
                            <div class="haritaperde"><button type="button" class="dugme haritaac">{!! Icons::svg('konum') !!}{{ t('iletisim.harita_ac') }}</button><small>{{ t('iletisim.harita_not') }}</small></div>
                        @endif
                    </div>
                    <div class="adreskart">
                        <h3>{!! Icons::svg('konum') !!}{{ $a['ad'] ?: t('iletisim.adres') }}</h3>
                        <address>{!! nl2br(e($a['adres'])) !!}</address>
                        <p class="dugmeler"><a class="dugme koyu" href="{{ $a['yol'] }}" target="_blank" rel="noopener">{{ t('iletisim.yol') }}</a><button type="button" class="adreskopya jsli" data-kopya="{{ preg_replace('/\s+/u', ' ', $a['adres']) }}" data-tamam="{{ t('iletisim.kopyalandi') }}">{!! Icons::svg('kopya') !!}{!! Icons::svg('tamam') !!}<span>{{ t('iletisim.adres_kopyala') }}</span></button></p>
                        <a class="metinlink" href="{{ $a['harita'] }}" target="_blank" rel="noopener">{{ t('iletisim.harita') }}</a>
                    </div>
                </div>
            @endforeach
        </section>
    @endif
</x-site>
