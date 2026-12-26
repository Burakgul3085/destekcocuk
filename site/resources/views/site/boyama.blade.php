{{-- Boyama masası: motoru resources/js/boya-motor.js, ekranı resources/js/boyama.js yönetir.
     JavaScript ya da ekran kartı desteği yoksa resim çıktı alınabilecek hâliyle durur. --}}
@php
    use App\Support\Icons;
    $name = $colouring->label();
    $tools = [
        'boyama.grup.hizli' => ['dolgu'],
        'boyama.grup.kalem' => ['kuru', 'keceli', 'fosfor', 'sim', 'gokkusagi'],
        'boyama.grup.pastel' => ['pastel', 'tebesir'],
        'boyama.grup.boya' => ['sulu', 'guaj', 'parmak', 'sprey'],
        'boyama.grup.yardim' => ['damga', 'dagit', 'silgi', 'damlalik'],
    ];
    $patterns = ['duz', 'sulu', 'pastel', 'gecis', 'sim', 'gokkusagi', 'puan', 'yildiz', 'kalp', 'cicek', 'cizgi', 'ekose'];
    $stamps = ['yildiz', 'kalp', 'cicek', 'kelebek', 'ay', 'bulut', 'isilti', 'nokta'];
    $palettes = ['canli', 'pastel', 'doga', 'deniz', 'gece', 'ten'];
    $texts = ['kaydedildi', 'kaydedilemedi', 'geri_yuklendi', 'sayi_yanlis', 'sayi_bitti', 'silinsin', 'indirildi', 'film', 'hata', 'kayip', 'suluboya_yok', 'renk_eklendi', 'alan_bos', 'once_boya', 'damlalik_ipucu', 'boyayan', 'kitabim', 'renk_no', 'kalan', 'ad_satiri', 'renk_adlari', 'acik_renk', 'koyu_renk'];
    $cover = $book?->edition()?->front?->url(160);
    $sampled = $colouring->has_sample && collect($colouring->areas)->contains(fn ($a) => filled($a[8] ?? null));
@endphp
<x-site :title="$name.' – '.t('boyama.ad')" :description="str_replace(':ad', $name, t('boyama.resim_aciklama'))" :image="$colouring->url($colouring->has_sample ? 'kucuk-renkli' : 'kucuk')" :seo="$colouring" :schema="[App\Support\Seo::colouring($colouring)]" class="atolyesayfa" :script="['resources/css/boyama.css', 'resources/js/boyama.js']">
    <section class="duzboyama">
        <h1>{{ $name }}</h1>
        <p>{{ t('boyama.betiksiz') }}</p>
        <img src="{{ $colouring->url() }}" alt="{{ $name }}" width="{{ $colouring->width }}" height="{{ $colouring->height }}">
        <p><a class="metinlink" href="{{ lroute('colouring.index') }}">{{ t('boyama.tum_resimler') }}</a></p>
    </section>

    <div class="atolye" data-atolye data-arac="{{ $colouring->level === 'kolay' ? 'dolgu' : 'pastel' }}" hidden>
        <header class="atust">
            <a class="atgeri" href="{{ lroute('colouring.index') }}">{!! Icons::svg('ok') !!}<span>{{ t('boyama.resimler') }}</span></a>
            <p class="atad">{{ $name }}</p>
            <div class="atislem">
                <button type="button" data-is="geri" aria-label="{{ t('boyama.geri_al') }}" title="{{ t('boyama.geri_al') }}" disabled><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 14 4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/></svg></button>
                <button type="button" data-is="yinele" aria-label="{{ t('boyama.yinele') }}" title="{{ t('boyama.yinele') }}" disabled><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 14 5-5-5-5"/><path d="M20 9H10a6 6 0 0 0 0 12h3"/></svg></button>
                <button type="button" data-is="menu" aria-expanded="false" aria-controls="atmenu" aria-label="{{ t('boyama.diger') }}" title="{{ t('boyama.diger') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h.01M12 12h.01M19 12h.01" stroke-width="4"/></svg></button>
                <button type="button" class="atbitti" data-is="bitti">{!! Icons::svg('tamam') !!}<span>{{ t('boyama.bitirdim') }}</span></button>
            </div>
            <div class="atmenu" id="atmenu" hidden>
                <button type="button" data-is="sigdir">{!! Icons::svg('buyut') !!}{{ t('boyama.sigdir') }}</button>
                <button type="button" data-is="tamekran">{!! Icons::svg('buyut') !!}{{ t('boyama.tam_ekran') }}</button>
                <button type="button" data-is="bosyazdir">{!! Icons::svg('yazici') !!}{{ t('boyama.bos_yazdir') }}</button>
                <button type="button" data-is="temizle">{!! Icons::svg('dondur') !!}{{ t('boyama.bastan') }}</button>
            </div>
        </header>

        <nav class="atkutu" aria-label="{{ t('boyama.boya_kutusu') }}">
            @foreach ($tools as $group => $list)
                <div class="atgrup" role="group" aria-label="{{ t($group) }}">
                    <h2>{{ t($group) }}</h2>
                    <div>@foreach ($list as $tool)<button type="button" data-arac="{{ $tool }}" aria-pressed="false"><x-boya-araci :ad="$tool"/><span>{{ t("boyama.arac.{$tool}") }}</span></button>@endforeach
                        @if ($loop->first && $sampled)<button type="button" data-is="sayi"><x-boya-araci ad="sayi"/><span>{{ t('boyama.sayilarla') }}</span></button>@endif</div>
                </div>
            @endforeach
        </nav>

        <div class="atmasa">
            <canvas class="atkagit" tabindex="0" role="img" aria-label="{{ str_replace(':ad', $name, t('boyama.tuval')) }}"></canvas>
            <canvas class="atsayilar" aria-hidden="true"></canvas>
            <span class="atimlec" aria-hidden="true"></span>
            <p class="atbekle"><span>{{ t('boyama.hazirlaniyor') }}</span></p>
            <div class="atyakin">
                <button type="button" data-is="yakin" aria-label="{{ t('boyama.yakinlastir') }}">+</button><button type="button" data-is="uzak" aria-label="{{ t('boyama.uzaklastir') }}">−</button>
            </div>
            <p class="atsoyle" role="status"></p>
            <p class="atkalan" hidden></p>
        </div>

        <aside class="atyan">
            <div class="atsekme" role="group" aria-label="{{ t('boyama.ayarlar') }}">
                <button type="button" class="atrenkdugme" data-panel="renk" aria-expanded="false"><i></i><span>{{ t('boyama.renkler') }}</span></button>
                <button type="button" data-panel="ayar" aria-expanded="false">{!! Icons::svg('suzgec') !!}<span class="atarad">{{ t('boyama.ayarlar') }}</span></button>
            </div>

            <section class="atpanel atayar" data-panelde="ayar" aria-label="{{ t('boyama.ayarlar') }}">
                <h2><span class="atsimdi"></span></h2>
                <p class="atnot"></p>
                <label class="atkay" data-icin="boy"><span>{{ t('boyama.kalinlik') }}</span><i class="atince" aria-hidden="true"></i><input type="range" min="0" max="100" value="40" data-ayar="boy"><i class="atkalin" aria-hidden="true"></i></label>
                <label class="atkay" data-icin="yogun"><span>{{ t('boyama.yogunluk') }}</span><i class="atacik" aria-hidden="true"></i><input type="range" min="5" max="100" value="70" data-ayar="yogun"><i class="atkoyu" aria-hidden="true"></i></label>
                <div class="atdesen" data-icin="desen" role="group" aria-label="{{ t('boyama.desen') }}">@foreach ($patterns as $p)<button type="button" data-desen="{{ $p }}" aria-pressed="false"><i class="d-{{ $p }}"></i><span>{{ t("boyama.desen.{$p}") }}</span></button>@endforeach</div>
                <div class="atikinci" data-icin="ikinci"><span>{{ t('boyama.ikinci_renk') }}</span><button type="button" class="atikincirenk" data-is="ikinci" aria-pressed="false" aria-label="{{ t('boyama.ikinci_renk') }}"></button></div>
                <div class="atdamga" data-icin="damga" role="group" aria-label="{{ t('boyama.damga') }}">@foreach ($stamps as $i => $s)<button type="button" data-damga="{{ $i }}" aria-pressed="false" aria-label="{{ t("boyama.damga.{$s}") }}" title="{{ t("boyama.damga.{$s}") }}"><canvas width="80" height="80"></canvas></button>@endforeach</div>
                <label class="atkilit" data-icin="kilit"><input type="checkbox" data-ayar="kilit" checked><i aria-hidden="true"></i><span><b>{{ t('boyama.tasma') }}</b><small>{{ t('boyama.tasma_not') }}</small></span></label>
            </section>

            <section class="atpanel atrenk" data-panelde="renk" aria-label="{{ t('boyama.renkler') }}">
                <div class="atserbest">
                    <div class="atpaletler" role="group" aria-label="{{ t('boyama.paletler') }}">
                        @if ($sampled)<button type="button" data-palet="resim" aria-pressed="false">{{ t('boyama.palet.resim') }}</button>@endif
                        @if ($cover)<button type="button" data-palet="kitap" aria-pressed="false">{{ t('boyama.palet.kitap') }}</button>@endif
                        @foreach ($palettes as $p)<button type="button" data-palet="{{ $p }}" aria-pressed="false">{{ t("boyama.palet.{$p}") }}</button>@endforeach
                        <button type="button" data-palet="benim" aria-pressed="false">{{ t('boyama.palet.benim') }}</button>
                    </div>
                    <div class="atrenkler" role="group" aria-label="{{ t('boyama.renkler') }}"></div>
                    <div class="atsonlar" role="group" aria-label="{{ t('boyama.son_renkler') }}" hidden></div>
                    <p class="atbos" hidden>{{ t('boyama.benim_bos') }}</p>
                    <div class="atyap" role="group" aria-label="{{ t('boyama.kendi_rengin') }}">
                        <button type="button" data-yap="sec" aria-pressed="true">{{ t('boyama.renk_sec') }}</button><button type="button" data-yap="karistir" aria-pressed="false">{{ t('boyama.karistir') }}</button>
                    </div>
                    <div class="atsec" data-yapim="sec">
                        <canvas class="atcark" width="360" height="360" tabindex="0" role="application" aria-label="{{ t('boyama.cark') }}"></canvas>
                        <div><label><span>{{ t('boyama.ton_acik') }}</span><input type="range" min="0" max="100" data-renk="acik"></label><label><span>{{ t('boyama.ton_canli') }}</span><input type="range" min="0" max="100" data-renk="canli"></label></div>
                    </div>
                    <div class="atkar" data-yapim="karistir" hidden>
                        <p>{{ t('boyama.karistir_not') }}</p>
                        <div class="atkaplar"><button type="button" data-kap="0" aria-pressed="true" aria-label="{{ t('boyama.kap_bir') }}"></button><span class="atsonuc" aria-hidden="true"></span><button type="button" data-kap="1" aria-pressed="false" aria-label="{{ t('boyama.kap_iki') }}"></button></div>
                        <label><span>{{ t('boyama.oran') }}</span><input type="range" min="0" max="100" value="50" data-renk="oran"></label>
                    </div>
                    <div class="atsonrenk"><i class="atbuyuk" aria-hidden="true"></i><button type="button" class="atsakla" data-is="sakla">{!! Icons::svg('kalp') !!}<span>{{ t('boyama.renk_sakla') }}</span></button></div>
                </div>
                <button type="button" class="atserbestdon" data-is="sayi" hidden>{!! Icons::svg('boya') !!}{{ t('boyama.serbest') }}</button>
                <div class="atnumaralar" role="group" aria-label="{{ t('boyama.sayilarla') }}" hidden></div>
            </section>
        </aside>

        <dialog class="atsor" aria-labelledby="atsorbaslik">
            <h2 id="atsorbaslik">{{ t('boyama.silinsin') }}</h2><p>{{ t('boyama.silinsin_not') }}</p>
            <div><button type="button" class="dugme" data-is="sil-evet">{{ t('boyama.sil_evet') }}</button><button type="button" class="dugme koyu" data-is="sil-hayir">{{ t('boyama.sil_hayir') }}</button></div>
        </dialog>

        <div class="atson" role="dialog" aria-modal="true" aria-labelledby="atsonbaslik" hidden>
            <div class="atsahne"><canvas aria-hidden="true"></canvas><div class="atcerceve"></div></div>
            <div class="atsonyan">
                <h2 id="atsonbaslik">{{ t('boyama.bitti_baslik') }}</h2>
                <p>{{ t('boyama.bitti_metin') }}</p>
                <label class="atisim"><span>{{ t('boyama.isim') }}</span><input type="text" maxlength="40" autocomplete="off" autocapitalize="words" spellcheck="false"><small>{{ t('boyama.isim_not') }}</small></label>
                <div class="atsondugme">
                    <button type="button" class="dugme" data-is="indir">{{ t('boyama.indir') }}</button>
                    <button type="button" class="dugme koyu" data-is="filmac">{{ t('boyama.film_izle') }}</button>
                    <button type="button" class="kucuk" data-is="yazdir">{!! Icons::svg('yazici') !!}{{ t('boyama.yazdir') }}</button>
                    <button type="button" class="kucuk" data-is="paylas" hidden>{!! Icons::svg('disari') !!}{{ t('boyama.paylas') }}</button>
                    <button type="button" class="kucuk" data-is="devam">{!! Icons::svg('boya') !!}{{ t('boyama.devam') }}</button>
                </div>
                @if ($book)
                    <a class="atkitap" href="{{ lroute('books.show', $book->slug) }}"><x-kapak :edition="$book->edition()" :title="$book->label()"/><span><small>{{ t($colouring->from_book ? 'boyama.kitaptan' : 'boyama.kitapla') }}</small><b>{{ $book->label() }}</b></span></a>
                @endif
                @if ($others->isNotEmpty())
                    <h3>{{ t('boyama.siradaki') }}</h3>
                    <ul class="atbaska">@foreach ($others as $o)<li><a href="{{ lroute('colouring.show', $o->slug) }}" aria-label="{{ $o->label() }}" title="{{ $o->label() }}"><img src="{{ $o->url('kucuk') }}" alt="" width="{{ $o->width }}" height="{{ $o->height }}" loading="lazy" decoding="async"></a></li>@endforeach</ul>
                @endif
            </div>
        </div>
        <button type="button" class="atfilmdur" data-is="filmdur" hidden>{{ t('boyama.film_dur') }}</button>
    </div>
    <script type="application/json" id="boyama-veri">{!! Js::encode($colouring->studio() + ['ad' => $name, 'kitap' => $book?->label(), 'kapak' => $cover, 'dosya' => $colouring->slug, 'kitaptan' => $colouring->from_book, 'site' => App\Support\Settings::get('site.name'), 'adres' => parse_url(url('/'), PHP_URL_HOST), 'bitti' => route('boyama.bitti', [], false), 'dil' => app()->getLocale(), 'metin' => collect($texts)->mapWithKeys(fn ($k) => [$k => t("boyama.{$k}")]), 'aracnot' => collect($tools)->flatten()->mapWithKeys(fn ($k) => [$k => t("boyama.not.{$k}")])]) !!}</script>
</x-site>
