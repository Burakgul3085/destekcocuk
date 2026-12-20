@php
    use App\Support\Settings;
    use App\Support\Theme;
    $title = Settings::text('contact.title') ?: t('menu.contact');
@endphp
<x-site :title="$title" :description="Settings::text('contact.text')" class="iletisimsayfa" :style="Theme::toneCss(Theme::tones(App\Support\Theme::color('sea')))">
    <section @class(['postane', 'formsuz' => ! $form, 'bilgili' => collect($info)->contains(fn ($v) => filled($v))])>
        <img class="pbulut p1" src="/gorsel/sahne/bulut1.webp" alt="" width="640" height="265"><img class="pbulut p2" src="/gorsel/sahne/bulut1.webp" alt="" width="640" height="265">
        <div class="postabilgi">
            <h1>{{ $title }}</h1>
            @if (Settings::text('contact.text'))<p class="bolumyazi">{!! nl2br(e(Settings::text('contact.text'))) !!}</p>@endif
            <x-iletisim-bilgi :info="$info"/>
        </div>
        @if ($form)<x-form :form="$form" class="mektup"/>@endif
        <img class="kus" src="/gorsel/sahne/kus.webp" alt="" width="300" height="220">
        <div class="tepeler" aria-hidden="true"><img class="ev" src="/gorsel/sahne/kulube.webp" alt="" width="420" height="476"><img class="tepe" src="/gorsel/sahne/tepe1.webp" alt="" width="1800" height="460"></div>
    </section>
    @if ($maps = collect($info['adresler'])->filter(fn ($a) => $a['gorsel'])->values()->all())
        <section class="haritalar">@foreach ($maps as $a)<a href="{{ $a['harita'] }}" target="_blank" rel="noopener"><img src="{{ $a['gorsel']->url(1600) }}" alt="{{ $a['gorsel']->localized('alt') ?: t('iletisim.harita') }}" width="{{ $a['gorsel']->width }}" height="{{ $a['gorsel']->height }}" loading="lazy"><span>{{ $a['ad'] ?: t('iletisim.harita') }}</span></a>@endforeach</section>
    @endif
</x-site>
