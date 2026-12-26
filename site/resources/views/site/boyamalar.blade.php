{{-- Boyama atölyesinin duvarı: ipe asılı resimler. Yarım kalanı tarayıcının kendi belleğinden resources/js/boyamalar.js gösterir. --}}
@php
    use App\Models\Colouring;
    use App\Support\Icons;
    $levels = $colourings->pluck('level')->unique();
@endphp
<x-site :title="t('boyama.ad')" :description="t('boyama.aciklama')" class="boyamalar" :script="['resources/css/boyama.css', 'resources/js/boyamalar.js']">
    <section class="bduvar">
        <header>
            <h1>{{ t('boyama.baslik') }}</h1>
            <p>{{ t($colourings->isEmpty() ? 'boyama.bos' : 'boyama.giris') }}</p>
            @if ($levels->count() > 1)
                <div class="bsuz jsli" role="group" aria-label="{{ t('boyama.kime') }}">
                    <button type="button" data-seviye="" aria-pressed="true">{{ t('boyama.hepsi') }}</button>
                    @foreach (array_keys(Colouring::LEVELS) as $level)@if ($levels->contains($level))<button type="button" data-seviye="{{ $level }}" aria-pressed="false">{{ t("boyama.seviye.{$level}") }}</button>@endif @endforeach
                </div>
            @endif
        </header>
        <ul class="basili">
            @foreach ($colourings as $c)
                <li data-seviye="{{ $c->level }}" data-no="{{ $c->id }}" data-surum="{{ $c->folder }}" @class(['yatay' => $c->width > $c->height])>
                    <a href="{{ lroute('colouring.show', $c->slug) }}">
                        <span class="bkagit" style="aspect-ratio:{{ $c->width }}/{{ $c->height }}">
                            <img src="{{ $c->url('kucuk') }}" alt="" width="{{ $c->width }}" height="{{ $c->height }}" @if ($loop->index > 5) loading="lazy" @endif decoding="async">
                            @if ($c->has_sample)<img class="brenk" src="{{ $c->url('kucuk-renkli') }}" alt="" loading="lazy" decoding="async">@endif
                        </span>
                        <span class="bad"><b>{{ $c->label() }}</b><small>{{ t("boyama.seviye.{$c->level}") }}</small></span>
                        @if ($book = $c->liveBook())<small class="bkitap">{{ str_replace(':kitap', $book->label(), t($c->from_book ? 'boyama.kitaptan_ad' : 'boyama.kitapla_ad')) }}</small>@endif
                        <em class="bdevam" hidden>{{ t('boyama.kaldigin') }}</em>
                    </a>
                </li>
            @endforeach
        </ul>
        @if ($colourings->isNotEmpty())<p class="bguven">{!! Icons::svg('tamam') !!}{{ t('boyama.guven') }}</p>@endif
    </section>
</x-site>
