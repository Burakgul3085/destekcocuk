{{-- Bülten: form bir mektup kâğıdı, şişeden en yeni kitabın mektubu çıkar; üye olununca mektup şişeyle fenere yüzer (resources/js/sise.js).
     3D yoksa ya da hareket kapalıysa resimli şişe durur; mektup ve form yine çalışır. --}}
@props(['b'])
@php
    use App\Support\Icons;
    $book = $b['kitap'];
    $id = 'sise-'.$b['bolum']->id;
@endphp
<div class="sisede" data-sise>
    <div class="siseyazi">
        <h2>{{ $b['bolum']->text('baslik') ?: t('menu.newsletter') }}</h2>
        @if ($b['bolum']->text('metin'))<p class="bolumyazi">{!! nl2br(e($b['bolum']->text('metin'))) !!}</p>@endif
    </div>
    <div class="siseyer">
        <img class="sise" src="/gorsel/sahne/sise.webp" alt="" width="520" height="371" loading="lazy">
        <button type="button" class="sisedokun jsli" aria-expanded="false" aria-controls="{{ $id }}" aria-label="{{ t('sise.ac') }}" data-ac="{{ t('sise.ac') }}" data-kapat="{{ t('sise.kapat') }}"><span aria-hidden="true">{{ t('sise.dokun') }}</span></button>
        <div class="sisemektup" id="{{ $id }}" hidden>
            @if ($book)
                <a href="{{ lroute('books.show', $book->slug) }}" style="--ton:{{ $book->tones()[3] }}"><span class="skapak"><x-kapak :edition="$book->edition()" :title="$book->label()"/></span><span><small>{{ t('sise.yeni_kitap') }}</small><b>{{ $book->label() }}</b><i>{!! Icons::svg('ok') !!}</i></span></a>
            @else
                <p>{{ t('sise.kitapsiz') }}</p>
            @endif
        </div>
    </div>
    <div class="formkart mektup denizmektup">
        <span class="pul" aria-hidden="true"></span>
        <svg class="damga" viewBox="0 0 120 80" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="38" cy="40" r="28"/><circle cx="38" cy="40" r="20"/><path d="M68 26q8-6 16 0t16 0 16 0M70 36q8-6 16 0t16 0 16 0M70 46q8-6 16 0t16 0 16 0M68 56q8-6 16 0t16 0 16 0" stroke-linecap="round"/></g></svg>
        <p class="siseselam">{{ t('sise.selam') }}</p>
        <x-uyelik :letter="true"/>
    </div>
    <canvas aria-hidden="true"></canvas>
</div>
