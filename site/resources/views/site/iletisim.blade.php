@php
    use App\Support\Contact;
    use App\Support\Icons;
    use App\Support\Menus;
    use App\Support\Settings;
    use App\Support\Theme;
    $title = Settings::text('contact.title') ?: t('menu.contact');
    $social = Menus::social();
    $map = Contact::showMap();
@endphp
<x-site :title="$title" :description="Settings::text('contact.text')" class="iletisimsayfa" :style="Theme::toneCss(Theme::tones(App\Support\Theme::color('sea')))">
    <section @class(['postane', 'formsuz' => ! $form, 'bilgili' => collect($info)->contains(fn ($v) => filled($v)) || $social])>
        <img class="pbulut p1" src="/gorsel/sahne/bulut1.webp" alt="" width="640" height="265"><img class="pbulut p2" src="/gorsel/sahne/bulut1.webp" alt="" width="640" height="265">
        <div class="postabilgi">
            <h1>{{ $title }}</h1>
            @if (Settings::text('contact.text'))<p class="bolumyazi">{!! nl2br(e(Settings::text('contact.text'))) !!}</p>@endif
            <x-iletisim-bilgi :info="$info"/>
            @if ($social)
                <div class="takip"><h2>{{ t('iletisim.takip') }}</h2><x-sosyal :links="$social"/></div>
            @endif
        </div>
        @if ($form)<x-form :form="$form" class="mektup"/>@endif
        <img class="kus" src="/gorsel/sahne/kus.webp" alt="" width="300" height="220">
        <div class="tepeler" aria-hidden="true"><img class="ev" src="/gorsel/sahne/kulube.webp" alt="" width="420" height="476"><img class="tepe" src="/gorsel/sahne/tepe1.webp" alt="" width="1800" height="460"></div>
    </section>
    @if ($info['adresler'])
        <section class="haritalar" id="harita" aria-labelledby="harita-baslik">
            <h2 id="harita-baslik">{{ t('iletisim.ziyaret') }}</h2>
            @foreach ($info['adresler'] as $a)
                <div class="harita">
                    <div class="haritaalan" @if ($map) data-harita="{{ $a['gom'] }}" data-baslik="{{ $a['ad'] ?: t('iletisim.adres') }}" @endif>
                        @if ($a['gorsel'])
                            <img class="haritaresim" src="{{ $a['gorsel']->url(1600) }}" alt="{{ $a['gorsel']->localized('alt') ?: t('iletisim.harita') }}" width="{{ $a['gorsel']->width }}" height="{{ $a['gorsel']->height }}" loading="lazy">
                        @else
                            <div class="haritacizim" aria-hidden="true"><i></i><i></i><i></i><b></b></div>
                        @endif
                        @if ($map)
                            <div class="haritaperde"><button type="button" class="dugme haritaac">{!! Icons::svg('konum') !!}{{ t('iletisim.harita_ac') }}</button><small>{{ t('iletisim.harita_not') }}</small></div>
                        @endif
                    </div>
                    <div class="haritabilgi">
                        <span class="ikon">{!! Icons::svg('konum') !!}</span>
                        <h3>{{ $a['ad'] ?: t('iletisim.adres') }}</h3>
                        <p>{!! nl2br(e($a['adres'])) !!}</p>
                        @if ($info['saatler'])<p class="saatnot">{!! Icons::svg('saat') !!}<span>{!! nl2br(e($info['saatler'])) !!}</span></p>@endif
                        <p class="dugmeler"><a class="dugme koyu" href="{{ $a['yol'] }}" target="_blank" rel="noopener">{{ t('iletisim.yol') }}</a><a class="metinlink" href="{{ $a['harita'] }}" target="_blank" rel="noopener">{{ t('iletisim.harita') }}</a></p>
                    </div>
                </div>
            @endforeach
        </section>
    @endif
</x-site>
