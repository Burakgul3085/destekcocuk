{{-- Toplu alım: ziyaretçi kitapları kamyona yükler, okula gönderir; seçim teklif formuna hazır gider (resources/js/kamyon.js).
     3D yoksa ya da hareket kapalıysa resimli kamyon durur, seçim yine çalışır. Formda kitap sorusu yoksa seçim hiç çıkmaz. --}}
@props(['b'])
@php
    use App\Support\Icons;
    $label = $b['bolum']->text('dugme') ?: $b['link']['ad'];
    $books = $b['books'];
@endphp
@if ($books->isEmpty())
    <div class="topluyazi">
        <h2>{{ $b['bolum']->text('baslik') ?: $b['link']['ad'] }}</h2>
        @if ($b['bolum']->text('metin'))<p class="bolumyazi">{!! nl2br(e($b['bolum']->text('metin'))) !!}</p>@endif
        <p class="dugmeler"><a class="sdugme" href="{{ $b['link']['adres'] }}"><span>{{ $label }}</span><i>{!! Icons::svg('ok') !!}</i></a></p>
    </div>
    <x-yolda/>
@else
    <div class="kyuk" data-kamyon data-form="form-{{ $b['form'] }}" data-okul="{{ t('kamyon.okul') }}" data-ipucu="{{ t('kamyon.ipucu') }}" data-toplam="{{ t('kamyon.toplam') }}" data-yolda="{{ t('kamyon.yolda') }}" data-vardi="{{ t('kamyon.vardi') }}">
        <div class="topluyazi">
            <h2>{{ $b['bolum']->text('baslik') ?: $b['link']['ad'] }}</h2>
            @if ($b['bolum']->text('metin'))<p class="bolumyazi">{!! nl2br(e($b['bolum']->text('metin'))) !!}</p>@endif
            <p class="dugmeler"><a class="sdugme" href="{{ $b['link']['adres'] }}" data-teklif><span>{{ $label }}</span><i>{!! Icons::svg('ok') !!}</i></a></p>
        </div>
        <div class="kraf jsli">
            <div class="krafbas">
                <h3>{{ t('kamyon.sec') }}</h3>
                <span class="oklar" hidden><button type="button" class="yon" data-ray="-1" aria-label="{{ t('ana.onceki') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button><button type="button" class="yon" data-ray="1" aria-label="{{ t('ana.sonraki') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button></span>
            </div>
            <ul @class(['kliste', 'az' => $books->count() < 7])>
                @foreach ($books as $book)
                    <li><button type="button" class="kkitap" aria-pressed="false" data-kitap="{{ $book->id }}" data-ad="{{ $book->label() }}" data-ton="{{ $book->tones()[3] }}" title="{{ $book->label() }}" aria-label="{{ str_replace(':ad', $book->label(), t('kamyon.yukle')) }}" style="--ton:{{ $book->tones()[3] }}"><x-kapak :edition="$book->edition()" :title="$book->label()"/><i aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.6 4.6L19 7.5" fill="none" stroke="currentColor" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round"/></svg></i></button></li>
                @endforeach
            </ul>
            <div class="kalt">
                <div class="kcocuk">
                    <label for="kcocuk-{{ $b['bolum']->id }}">{{ t('kamyon.cocuk') }}</label>
                    <span><button type="button" data-adim="-5" aria-label="{{ t('kamyon.azalt') }}">−</button><input id="kcocuk-{{ $b['bolum']->id }}" value="25" inputmode="numeric" maxlength="3" autocomplete="off"><button type="button" data-adim="5" aria-label="{{ t('kamyon.artir') }}">+</button></span>
                </div>
                <p class="ktoplam" role="status">{{ t('kamyon.ipucu') }}</p>
                <button type="button" class="sdugme kgit" disabled><span>{{ t('kamyon.git') }}</span><i>{!! Icons::svg('ok') !!}</i></button>
                <a class="sdugme kiste" href="{{ $b['link']['adres'] }}" data-teklif hidden><span>{{ t('kamyon.teklif') }}</span><i>{!! Icons::svg('ok') !!}</i></a>
            </div>
        </div>
        <div class="kvardi" hidden>
            <p role="status"></p>
            <div><a class="sdugme" href="{{ $b['link']['adres'] }}" data-teklif><span>{{ t('kamyon.teklif') }}</span><i>{!! Icons::svg('ok') !!}</i></a><button type="button" class="sdugme ikinci kyeni">{!! Icons::svg('dondur') !!}<span>{{ t('kamyon.yeniden') }}</span></button></div>
        </div>
        <x-yolda/>
        <canvas aria-hidden="true"></canvas>
    </div>
@endif
