{{-- Toplu alım: Vakvak'ın kitap deposu. Raftan seçilen kitap 3D kamyona yüklenir, istek ulaşınca kamyon yola çıkar (resources/js/toplu.js, depo.js).
     3D yoksa ya da hareket kapalıysa resimler durur, form aynı çalışır. Formda kitap sorusu yoksa kamyonlu bölüm çıkmaz. --}}
@php
    use App\Support\Contact;
    use App\Support\FormFields;
    use App\Support\Icons;
    use App\Support\Settings;
    $title = Settings::text('bulk.title') ?: t('menu.bulk');
    $info = Contact::info();
    $steps = collect(Settings::get('bulk.steps'))->map(fn ($s) => ['baslik' => FormFields::text($s['baslik'] ?? null), 'metin' => FormFields::text($s['metin'] ?? null)])->filter(fn ($s) => $s['baslik'] !== '')->values();
    $art = [['yigin', 640, 524], ['kus', 300, 220], ['kamyon', 900, 492], ['balon', 480, 744], ['ordek', 520, 375]];
    $shelf = collect($form->fields)->contains('type', 'kitap');
@endphp
<x-site :title="$title" :description="Settings::text('bulk.text')" class="topluksayfa" script="resources/js/toplu.js">
    <section class="depobas">
        <img class="dkasaba" src="/gorsel/sahne/kasaba2.webp" alt="" width="1100" height="978"><img class="dagac" src="/gorsel/sahne/agac3.webp" alt="" width="440" height="640">
        <div class="topluyazi">
            <h1>{{ $title }}</h1>
            @if (Settings::text('bulk.text'))<p class="bolumyazi">{!! nl2br(e(Settings::text('bulk.text'))) !!}</p>@endif
            <p class="dugmeler"><a class="dugme koyu" href="#form-{{ $form->id }}">{{ $form->localized('title') ?: t('menu.bulk') }}</a></p>
        </div>
        <x-depo/>
        <canvas data-gorus="bas" aria-hidden="true"></canvas>
    </section>
    @if ($steps->isNotEmpty())
        <section class="duraklar" style="--n:{{ $steps->count() }}">
            <h2>{{ t('toplu.nasil') }}</h2>
            <ol data-durak>
                @foreach ($steps as $i => $step)
                    @php [$img, $w, $h] = $art[$i % count($art)]; @endphp
                    <li><span class="adimno" aria-hidden="true">{{ $i + 1 }}</span><div><h3>{{ $step['baslik'] }}</h3>@if ($step['metin'])<p>{{ $step['metin'] }}</p>@endif</div><img src="/gorsel/sahne/{{ $img }}.webp" alt="" width="{{ $w }}" height="{{ $h }}" loading="lazy"></li>
                @endforeach
            </ol>
        </section>
    @endif
    @if ($blocks->isNotEmpty())<div class="toplumetin"><x-govde :blocks="$blocks"/></div>@endif
    <section @class(['teklif', 'yansiz' => ! $shelf])>
        @if ($shelf)
            <aside class="depoyan" data-depo data-tabela="{{ t('toplu.tabela') }}" data-bos="{{ t('toplu.bos') }}" data-yuk="{{ t('toplu.yuk') }}" data-yola="{{ t('toplu.yola') }}" data-yolabos="{{ t('toplu.yolabos') }}" data-cikar="{{ t('toplu.cikar') }}">
                <div class="depokutu"><x-depo/><canvas data-gorus="yan" aria-hidden="true"></canvas></div>
                <div class="yukliste jsli">
                    <h2>{{ t('toplu.liste') }}</h2>
                    <p class="yuktoplam" role="status">{{ t('toplu.bos') }}</p>
                    <ul tabindex="-1" hidden></ul>
                </div>
            </aside>
        @endif
        <x-form :form="$form" raf/>
        @if ($info['telefonlar'] || $info['epostalar'] || $info['whatsapp'])
            <div class="soruserit"><h2>{{ t('toplu.soru') }}</h2><x-iletisim-bilgi :info="$info"/></div>
        @endif
    </section>
    @if ($shelf)
        <div class="yukbar" hidden><span>{!! Icons::svg('kamyon') !!}<b></b></span><button type="button">{{ t('toplu.devam') }}{!! Icons::svg('ok') !!}</button></div>
    @endif
</x-site>
