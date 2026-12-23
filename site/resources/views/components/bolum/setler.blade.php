{{-- Setler: her biri kurdeleli bir hediye kutusu, dokununca açılır (resources/js/hediye.js).
     3D yoksa aynı liste sabit durur: kapaklar yan yana, altında düz bir kutu. --}}
@props(['b'])
@php
    use App\Enums\Stock;
    use App\Support\Icons;
    use App\Support\Theme;
@endphp
<div class="hediye" data-hediye>
    <canvas aria-hidden="true"></canvas>
    <div class="hediyebas">
        <h2>{{ $b['bolum']->text('baslik') ?: t('menu.sets') }}</h2>
        @if ($b['bolum']->text('metin'))<p>{{ $b['bolum']->text('metin') }}</p>@endif
    </div>
    <ul @class(['hediyeler', 'az' => $b['sets']->count() < 3])>
        @foreach ($b['sets'] as $set)
            @php
                $books = $set->cover ? collect() : $set->books->take(6)->values();
                $n = max(1, $books->count());
                $address = lroute('sets.show', $set->slug);
                $name = fn (string $key) => str_replace(':ad', $set->label(), t($key));
            @endphp
            <li style="{{ Theme::toneCss($set->tones()) }};--sut:{{ $n > 4 ? (int) ceil($n / 2) : $n }};--dar:{{ $n > 2 ? (int) ceil($n / 2) : $n }}">
                <div @class(['hkitaplar', 'tekgorsel' => $set->cover])>
                    @if ($set->cover)
                        <a class="hkitap gorsel" href="{{ $address }}" data-ad="{{ $set->label() }}" data-ton="{{ $set->tones()[3] }}" aria-label="{{ $set->label() }}" style="--or:{{ round($set->cover->width / max(1, $set->cover->height), 4) }}"><img src="{{ $set->cover->url(960) }}" alt="" width="{{ $set->cover->width }}" height="{{ $set->cover->height }}" loading="lazy" decoding="async"></a>
                    @else
                        @foreach ($books as $book)
                            <a class="hkitap" href="{{ lroute('books.show', $book->slug) }}" data-ad="{{ $book->label() }}" data-ton="{{ $book->tones()[3] }}" style="--ton:{{ $book->tones()[3] }}"><x-kapak :edition="$book->edition()" :title="$book->label()"/><span>{{ $book->label() }}</span></a>
                        @endforeach
                    @endif
                </div>
                <div class="hkap">
                    <span class="hcizim" aria-hidden="true"></span>
                    <button type="button" class="hkutu" aria-expanded="false" aria-label="{{ $name('set.kutu_ac') }}" data-ac="{{ $name('set.kutu_ac') }}" data-kapat="{{ $name('set.kutu_kapat') }}">@if ($loop->first)<span class="hdokun" aria-hidden="true">{{ t('set.dokun') }}</span>@endif</button>
                    @if ($saving = $set->gain())<p class="hkazanc" title="{{ t('set.kazanc_not') }}"><span><b>{{ tl($saving) }}</b> {{ t('set.kazanc') }}</span><span class="gizli">, {{ t('set.kazanc_not') }}</span></p>@endif
                </div>
                <div class="hetiket">
                    <h3>{{ $set->label() }}</h3>
                    <p>@if ($set->books->isNotEmpty())<span>{{ str_replace(':sayi', $set->books->count(), t('set.sayi')) }}</span>@endif<x-fiyat :product="$set"/>@if ($set->stock !== Stock::InStock)<em>{{ t("durum.{$set->stock->value}") }}</em>@endif</p>
                    <a class="sdugme" href="{{ $address }}" aria-label="{{ $set->label() }}: {{ t('set.incele') }}"><span>{{ t('set.incele') }}</span><i>{!! Icons::svg('ok') !!}</i></a>
                </div>
            </li>
        @endforeach
    </ul>
    <p class="hediyealt">
        <span class="oklar jsli" hidden><button type="button" class="yon" data-ray="-1" aria-label="{{ t('ana.onceki') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button><button type="button" class="yon" data-ray="1" aria-label="{{ t('ana.sonraki') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button></span>
        <a class="sdugme ikinci" href="{{ lroute('sets.index') }}">{!! Icons::svg('set') !!}<span>{{ t('ana.tum_setler') }}</span></a>
    </p>
</div>
