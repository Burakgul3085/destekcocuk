@props(['b'])
<div class="rafbas"><h2>{{ $b['bolum']->text('baslik') }}</h2>
    @if ($b['yaslar']->isNotEmpty())
        <div class="suzgec jsli" role="group" aria-label="{{ t('liste.yas') }}"><button type="button" data-yas="" aria-pressed="true">{{ t('liste.hepsi') }}</button>@foreach ($b['yaslar'] as $age)<button type="button" data-yas="{{ $age->id }}" aria-pressed="false">{{ $age->label() }}</button>@endforeach</div>
    @endif
</div>
@if ($b['bolum']->text('metin'))<p class="rafyazi">{{ $b['bolum']->text('metin') }}</p>@endif
<ul class="kitaplar ray" tabindex="0" aria-label="{{ $b['bolum']->text('baslik') }}">@foreach ($b['books'] as $book)<x-kitap :book="$book" :transition="false" :ages="true"/>@endforeach</ul>
<p class="rafbos" hidden>{{ t('ana.raf_bos') }}</p>
<div class="rayok">
    <span class="oklar jsli"><button type="button" class="yon" data-ray="-1" aria-label="{{ t('ana.onceki') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button><button type="button" class="yon" data-ray="1" aria-label="{{ t('ana.sonraki') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button></span>
    @if ($b['tumu'])<a class="metinlink" href="{{ $b['tumu']['adres'] }}">{{ t('ana.tum_kitaplar') }}</a>@endif
</div>
