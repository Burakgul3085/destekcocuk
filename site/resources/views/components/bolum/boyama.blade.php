{{-- Renkleri eksik sayfa: farenin ya da parmağın değdiği yer renklenir (resources/js/boya-bolum.js).
     Ekran kartı yoksa çizgi resmi durur, üstüne gelince boyalı hâli açılır. --}}
@props(['b'])
@php
    use App\Support\Icons;
    $c = $b['colouring'];
    $s = $b['bolum'];
@endphp
<div class="eksik" data-eksik data-cizgi="{{ $c->url() }}" data-alan="{{ $c->url('alan') }}" data-renkli="{{ $c->url('renkli') }}" style="--or:{{ $c->width }}/{{ $c->height }}">
    <div class="eksikyazi">
        <h2>{{ $s->text('baslik') ?: t('boyama.bolum_baslik') }}</h2>
        @if ($s->text('metin'))<p class="bolumyazi">{!! nl2br(e($s->text('metin'))) !!}</p>@endif
        <p class="dugmeler">
            <a class="sdugme" href="{{ lroute('colouring.show', $c->slug) }}">{!! Icons::svg('boya') !!}<span>{{ $s->text('dugme') ?: t('boyama.basla') }}</span><i>{!! Icons::svg('ok') !!}</i></a>
            <a class="sdugme ikinci" href="{{ lroute('colouring.index') }}"><span>{{ t('boyama.tum_resimler') }}</span></a>
        </p>
    </div>
    <div class="eksikresim" role="img" aria-label="{{ $c->label() }}: {{ t('boyama.bolum_ipucu') }}">
        <img src="{{ $c->url('kucuk') }}" alt="" width="{{ $c->width }}" height="{{ $c->height }}" loading="lazy" decoding="async">
        <canvas aria-hidden="true"></canvas>
    </div>
</div>
