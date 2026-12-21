{{-- Her sayfadaki arama penceresi: yazdıkça gruplu öneriler gelir, Enter bütün sonuçlar sayfasını açar --}}
@php
    use App\Support\Icons;
    use App\Support\SiteSearch;
    $quick = SiteSearch::quick();
@endphp
<dialog class="arama" aria-label="{{ t('arama.ac') }}">
    <form action="{{ lroute('search') }}" data-ara="{{ lroute('search') }}" role="search">
        <div class="aramakutu">
            {!! Icons::svg('ara') !!}
            <label class="gizli" for="q">{{ t('arama.kutu') }}</label>
            <input id="q" name="q" type="search" placeholder="{{ t('arama.kutu') }}" autocomplete="off" maxlength="80" enterkeyhint="search">
            <span class="aramadon" aria-hidden="true"></span>
        </div>
        <button type="button" class="kapa">{{ t('genel.kapat') }}</button>
    </form>
    <div class="aramaici">
        <div class="aramabos">
            @if ($quick['sayfalar'])<p class="aramabaslik">{{ t('arama.hizli') }}</p><ul class="aramacip">@foreach ($quick['sayfalar'] as $q)<li><a href="{{ $q['adres'] }}">{{ $q['ad'] }}</a></li>@endforeach</ul>@endif
            @if ($quick['yaslar'])<p class="aramabaslik">{{ t('arama.yasa') }}</p><ul class="aramacip yas">@foreach ($quick['yaslar'] as $q)<li><a href="{{ $q['adres'] }}">{{ $q['ad'] }}</a></li>@endforeach</ul>@endif
        </div>
        <div class="aramasonuc" aria-live="polite"></div>
        <p class="aramayok" hidden>{{ t('arama.yok') }}</p>
    </div>
    <div class="aramaalt"><span class="aramaipucu">{{ t('arama.ipucu') }}</span><a class="tumu" href="{{ lroute('search') }}" hidden>{{ t('arama.tumu') }}{!! Icons::svg('ok') !!}</a></div>
    @foreach (['kitap', 'kisi', 'seri', 'set', 'kategori', 'yazi' => 'blog', 'sayfa', 'yas', 'tur', 'blog', 'ok'] as $key => $icon)
        <template data-ikon="{{ is_string($key) ? $key : $icon }}">{!! Icons::svg($icon) !!}</template>
    @endforeach
</dialog>
