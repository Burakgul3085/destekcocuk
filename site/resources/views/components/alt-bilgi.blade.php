{{-- Sitenin altı: denizin altı. Her şey panelden, girilmeyen bilgi yer tutmaz. Canlılar süstür (resources/js/dip.js), hareket kapalıyken durur --}}
@props(['name', 'brands', 'legal', 'social', 'contact', 'analytics'])
@php
    use App\Support\Contact;
    use App\Support\Icons;
    use App\Support\Menus;
    use App\Support\Settings;
    use App\Support\Theme;
    $menu = Menus::items('alt');
    $groups = collect($menu)->groupBy('baslik')->sortKeysDesc(); // önce Yayınlar
    $hours = App\Support\Hours::data();
    $address = $contact['adresler'][0] ?? null;
    $reach = $contact['telefonlar'] || $contact['epostalar'] || $contact['whatsapp'] || $address;
    $credit = Settings::get('credit.show') && filled(Settings::get('credit.name'));
    $creditPhone = $credit ? Contact::dial((string) Settings::get('credit.phone')) : '';
    $deep = Theme::textOn(Theme::color('deep')) === '#ffffff' ? 'color-mix(in oklab,var(--derin) 50%,#061229)' : 'var(--derin)';
    $img = fn (string $file, int $w, int $h) => '<img src="/gorsel/'.$file.'.webp" alt="" width="'.$w.'" height="'.$h.'" loading="lazy" draggable="false">';
@endphp
<footer class="altbilgi" style="--dibi:{{ $deep }}">
    <x-dalgalar/>
    <div class="dip" aria-hidden="true">
        <i class="dipisik"></i><i class="huzme"></i>
        <span class="yuzer balina">{!! $img('dip/balina', 920, 470) !!}</span><span class="yuzer kaplumbaga">{!! $img('dip/kaplumbaga', 460, 330) !!}</span><span class="yuzer denizanasi">{!! $img('dip/denizanasi', 260, 380) !!}</span>
        <span class="yuzer b1">{!! $img('sahne/balik', 260, 165) !!}</span><span class="yuzer b2">{!! $img('sahne/balik2', 260, 165) !!}</span><span class="yuzer b3">{!! $img('sahne/balik', 260, 165) !!}</span><span class="yuzer b4">{!! $img('sahne/balik2', 260, 165) !!}</span>
        @foreach ([[6, 9, 11], [13, 16, 15], [21, 7, 9], [34, 12, 17], [47, 8, 13], [61, 18, 19], [72, 9, 12], [83, 14, 16], [91, 8, 10], [96, 20, 18]] as $i => [$x, $size, $time])<b style="--x:{{ $x }}%;--b:{{ $size }}px;--s:{{ $time }}s;--g:-{{ $i * 2.3 }}s"></b>@endforeach
    </div>
    <div class="alt">
        <div class="altmarka">
            <p class="altslogan">{{ Settings::text('site.slogan') }}</p>
            @if (Settings::text('site.company'))<p class="altkurum">{!! nl2br(e(Settings::text('site.company'))) !!}</p>@endif
            @if ($social)
                <div class="alttakip"><p class="altbaslik">{{ t('alt.takip') }}</p><x-sosyal :links="$social" class="altsosyal"/></div>
            @endif
        </div>
        @if ($menu || $reach)
        <div @class(['altust', 'tek' => ! $menu || ! $reach])>
            @if ($menu)
                <nav class="altmenu altkart" aria-label="{{ t('menu.alt') }}">
                    <p class="altbaslik">{{ t('alt.kesfet') }}</p>
                    <div @class(['altgruplar', 'tek' => $groups->count() < 2])>
                        @foreach ($groups as $key => $items)
                            <div>
                                @if ($groups->count() > 1)<p class="altgrup" id="alt-{{ $key }}">{{ t("alt.{$key}") }}</p>@endif
                                <ul @if ($groups->count() > 1) aria-labelledby="alt-{{ $key }}" @endif>@foreach ($items as $item)<li><a href="{{ $item['adres'] }}" @if ($item['acik']) aria-current="page" @endif @if ($item['dis']) target="_blank" rel="noopener" @endif>{!! Icons::svg('ileri') !!}<span>{{ $item['ad'] }}</span></a></li>@endforeach</ul>
                            </div>
                        @endforeach
                    </div>
                </nav>
            @endif
            @if ($reach)
                <div class="altiletisim altkart">
                    <p class="altbaslik">{{ t('alt.iletisim') }}</p>
                    @foreach ($contact['telefonlar'] as $i => $p)<a @class(['alttel', 'ilk' => ! $i]) href="{{ $p['adres'] }}" aria-label="{{ $p['ad'] ?: t('iletisim.telefon') }}: {{ $p['no'] }}">@if ($p['ad'])<small>{{ $p['ad'] }}</small>@endif{{ $p['no'] }}</a>@endforeach
                    <ul class="altbilgiler">
                        @if ($contact['saatler'])<li>{!! Icons::svg('saat') !!}<div><span>{!! nl2br(e($contact['saatler'])) !!}</span>@if ($hours)<p class="durum" data-saat="{{ json_encode($hours) }}" data-acik="{{ t('iletisim.acik') }}" data-kapali="{{ t('iletisim.kapali') }}" data-kapanis="{{ t('iletisim.kapanis') }}" data-acilis="{{ t('iletisim.acilis') }}" data-bugun="{{ t('iletisim.bugun') }}" data-yarin="{{ t('iletisim.yarin') }}" hidden><span></span><i></i></p>@endif</div></li>@endif
                        @foreach ($contact['epostalar'] as $e)<li>{!! Icons::svg('eposta') !!}<div><a href="mailto:{{ $e['adres'] }}">{!! str_replace('@', '<wbr>@', e($e['adres'])) !!}</a></div></li>@endforeach
                        @if ($address)<li>{!! Icons::svg('konum') !!}<div><a href="{{ Contact::hasPage() ? lroute('contact').'#harita' : $address['harita'] }}" @unless (Contact::hasPage()) target="_blank" rel="noopener" @endunless>{{ preg_replace('/\s*\R\s*/u', ', ', trim($address['adres'])) }}</a><a class="altyol" href="{{ $address['yol'] }}" target="_blank" rel="noopener">{{ t('iletisim.yol') }}</a></div></li>@endif
                    </ul>
                    @if (Contact::hasPage() || $contact['whatsapp'])
                        <p class="altdugme">
                            @if (Contact::hasPage())<a href="{{ lroute('contact') }}">{!! Icons::svg('eposta') !!}{{ t('alt.yaz') }}</a>@endif
                            @if ($contact['whatsapp'])<a class="wp" href="{{ $contact['whatsapp'] }}" target="_blank" rel="noopener">{!! Icons::svg('whatsapp') !!}WhatsApp</a>@endif
                        </p>
                    @endif
                </div>
            @endif
        </div>
        @endif
    </div>
    <div class="dipzemin">
        <div class="dipbitki" aria-hidden="true">
            <svg class="kaya" viewBox="0 0 1600 200" preserveAspectRatio="none"><path d="M0 120C120 60 220 70 330 110C460 156 560 60 700 84C840 108 900 160 1040 118C1170 78 1290 40 1410 78C1490 104 1550 96 1600 84V200H0Z"/></svg>
            <span class="bitki y1">{!! $img('dip/yosun1', 230, 460) !!}</span><span class="bitki m1">{!! $img('dip/mercan1', 330, 330) !!}</span><span class="bitki y2">{!! $img('dip/yosun2', 260, 360) !!}</span><span class="bitki k1">{!! $img('sahne/yigin', 640, 524) !!}</span>
            <span class="bitki m2">{!! $img('dip/mercan2', 300, 230) !!}</span><span class="bitki y3">{!! $img('dip/yosun2', 260, 360) !!}</span><span class="bitki m3">{!! $img('dip/mercan1', 330, 330) !!}</span><span class="ahtapot">{!! $img('dip/ahtapot', 520, 440) !!}</span><span class="bitki y4">{!! $img('dip/yosun1', 230, 460) !!}</span>
        </div>
        <a class="yukari" href="#">{!! Icons::svg('ok') !!}<span>{{ t('alt.yukari') }}</span></a>
        <svg class="kumkenar" viewBox="0 0 1600 90" preserveAspectRatio="none" aria-hidden="true"><path class="ark" d="M0 34C140 4 260 10 400 34C560 60 700 24 860 20C1030 16 1130 54 1290 44C1420 36 1500 12 1600 20V92H0Z"/><path d="M0 60C160 40 300 34 460 54C640 76 760 60 920 48C1080 36 1240 66 1390 62C1480 60 1550 48 1600 44V92H0Z"/></svg>
    </div>
    <div class="kum">
        @if ($brands->isNotEmpty())
            <div class="markalar">
                <p class="markabaslik"><span>{{ t('menu.markalar') }}</span></p>
                <ul>
                    @foreach ($brands as $b)
                        <li>
                            @if ($b['adres'])<a href="{{ $b['adres'] }}" target="_blank" rel="noopener" @if ($b['logo']) aria-label="{{ $b['ad'] }}" title="{{ $b['ad'] }}" @endif>@endif
                            @if ($b['logo'])<img src="{{ $b['logo']->url(480) }}" alt="{{ $b['adres'] ? '' : $b['ad'] }}" width="{{ $b['logo']->width }}" height="{{ $b['logo']->height }}" loading="lazy">@else<span class="markaad">{{ $b['ad'] }}</span>@endif
                            @if ($b['adres'])</a>@endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="hak">
            <p>© {{ now()->year }} {{ $name }}. {{ t('alt.hak') }}</p>
            @if ($legal || $analytics)<nav aria-label="{{ t('menu.yasal') }}">@foreach ($legal as $item)<a href="{{ $item['adres'] }}" @if ($item['dis']) target="_blank" rel="noopener" @endif>{{ $item['ad'] }}</a>@endforeach @if ($analytics)<button type="button" class="cerezac" hidden>{{ t('cerez.ayar') }}</button>@endif</nav>@endif
            @if ($credit)
                <div class="imza">
                    <span class="imzaikon">{!! Icons::svg('kod') !!}</span>
                    <span class="imzaad">@if (Settings::text('credit.title'))<small>{{ Settings::text('credit.title') }}</small>@endif<b>{{ Settings::get('credit.name') }}</b></span>
                    <span class="imzabag">
                        @if ($creditPhone)<a href="tel:{{ $creditPhone }}" aria-label="{{ t('iletisim.telefon') }}: {{ Settings::get('credit.phone') }}" title="{{ Settings::get('credit.phone') }}">{!! Icons::svg('telefon') !!}</a>@endif
                        @if (Settings::get('credit.email'))<a href="mailto:{{ Settings::get('credit.email') }}" aria-label="{{ t('iletisim.eposta') }}: {{ Settings::get('credit.email') }}" title="{{ Settings::get('credit.email') }}">{!! Icons::svg('eposta') !!}</a>@endif
                        @if (Settings::get('credit.linkedin'))<a href="{{ Settings::get('credit.linkedin') }}" target="_blank" rel="noopener" aria-label="LinkedIn: {{ Settings::get('credit.name') }}" title="LinkedIn">{!! Icons::svg('linkedin') !!}</a>@endif
                    </span>
                </div>
            @endif
        </div>
        <span class="kumsus s1" aria-hidden="true">{!! $img('dip/yildizdeniz', 170, 165) !!}</span><span class="kumsus s2" aria-hidden="true">{!! $img('dip/kabuk', 190, 160) !!}</span>
    </div>
</footer>
