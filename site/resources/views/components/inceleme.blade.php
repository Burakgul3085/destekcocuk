{{-- 3D kitap ve düğmeleri (kitap.js çalıştırır); sayfada yalnız bir tane olabilir --}}
@props(['chosen', 'viewer', 'title', 'texts', 'has3d' => true, 'lazy' => false])
<section class="inceleme" aria-label="{{ t('onizleme.ad') }}">
    <div class="masa">
        <div class="duz" style="--or:{{ $viewer[$chosen->id]['oran'] }}"><x-kapak :edition="$chosen" :title="$title" :width="960" :lazy="$lazy"/></div>
        @if ($has3d)<canvas tabindex="0" role="img" aria-label="{{ str_replace(':ad', $title, t('onizleme.gorunum')) }}"></canvas>@endif
        <p class="ipucu" hidden></p>
    </div>
    {{-- Düğmeler baştan yer tutar; kitap hazır olunca kapak yerinden oynamaz --}}
    <div class="kumanda" @if (! $has3d) hidden @endif>
        <button type="button" class="dugme ac" @if (! $viewer[$chosen->id]['sayfalar']) hidden @endif>{{ $texts['ac'] }}</button>
        <span class="cevir" hidden><button type="button" class="yon geri" aria-label="{{ $texts['onceki'] }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button><output class="sayfa" aria-live="polite"></output><button type="button" class="yon ileri" aria-label="{{ $texts['sonraki'] }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button></span>
        <button type="button" class="kucuk arka">{{ $texts['arka'] }}</button>
        <button type="button" class="kucuk kapat" hidden>{{ $texts['kapat'] }}</button>
        <button type="button" class="kucuk ses" aria-pressed="false" @if (! $viewer[$chosen->id]['sayfalar']) hidden @endif>{{ $texts['ses_kapali'] }}</button>
        <button type="button" class="kucuk buyut" aria-pressed="false">{{ $texts['buyut'] }}</button>
    </div>
</section>
