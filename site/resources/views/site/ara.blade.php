@php
    use App\Support\Icons;
    $title = $text !== '' ? "{$text} – ".t('arama.baslik') : t('arama.baslik');
@endphp
<x-site :title="$title" :index="false" class="arasayfa">
    <header class="araust">
        <div class="arabas">
            <h1>{{ $text !== '' ? t('arama.baslik') : t('arama.bos_baslik') }}</h1>
            <form class="arakutu" action="{{ lroute('search') }}" role="search">
                {!! Icons::svg('ara') !!}
                <label class="gizli" for="ara-q">{{ t('arama.kutu') }}</label>
                <input id="ara-q" name="q" type="search" value="{{ $text }}" placeholder="{{ t('arama.kutu') }}" maxlength="80" enterkeyhint="search">
                <button class="dugme koyu">{{ t('arama.baslik') }}</button>
            </form>
            @if ($text !== '')<p class="arasayi">{{ str_replace([':n', ':q'], [$total, $text], t('arama.sonuc')) }}</p>@endif
            @if (count($groups) > 1)
                <nav class="aragruplar" aria-label="{{ t('arama.baslik') }}">@foreach ($groups as $g)<a href="#sonuc-{{ $g['tur'] }}">{{ $g['baslik'] }}<span>{{ $g['toplam'] }}</span></a>@endforeach</nav>
            @endif
        </div>
        <div class="arasahne" aria-hidden="true"><img class="as-yigin" src="/gorsel/sahne/yigin.webp" alt="" width="640" height="524"><img class="as-baykus" src="/gorsel/sahne/baykus.webp" alt="" width="400" height="500"><img class="as-yildiz" src="/gorsel/sahne/yildiz.webp" alt="" width="160" height="160"></div>
    </header>
    <section class="aralist" data-arama="{{ $total }}">
        <x-kesik :colors="['color-mix(in oklab,var(--deniz) 55%,#fff)', 'color-mix(in oklab,var(--ana) 40%,#fff)', '#FFF9EC']"/>
        @forelse ($groups as $g)
            <section class="aragrup" id="sonuc-{{ $g['tur'] }}" data-tur="{{ $g['tur'] }}">
                <h2>{!! Icons::svg($g['tur'] === 'yazi' ? 'blog' : $g['tur']) !!}{{ $g['baslik'] }}<span>{{ $g['toplam'] }}</span></h2>
                <ul class="arasonuclar">@foreach ($g['ogeler'] as $item)<x-arama-oge :item="$item"/>@endforeach</ul>
            </section>
        @empty
            <div class="arabos">
                <img src="/gorsel/ordek.webp" alt="" width="520" height="440">
                <p>{{ $text !== '' ? t('arama.yok') : t('arama.kutu') }}</p>
                @if ($quick)<p class="aramabaslik">{{ t('arama.hizli') }}</p><ul class="aramacip">@foreach ($quick as $q)<li><a href="{{ $q['adres'] }}">{{ $q['ad'] }}</a></li>@endforeach</ul>@endif
                @if ($ages->isNotEmpty())<p class="aramabaslik">{{ t('arama.yasa') }}</p><ul class="aramacip yas">@foreach ($ages as $a)<li><a href="{{ lroute('books.index', ['yas' => $a->slug]) }}">{{ $a->label() }}</a></li>@endforeach</ul>@endif
            </div>
        @endforelse
    </section>
</x-site>
