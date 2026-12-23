{{-- 3D kitap ve düğmeleri (kitap.js çalıştırır); sayfada yalnız bir tane olabilir. simge: ana sayfadaki yuvarlak simgeli düğmeler --}}
@props(['chosen', 'viewer', 'title', 'texts', 'has3d' => true, 'lazy' => false, 'simge' => false])
<section class="inceleme" aria-label="{{ t('onizleme.ad') }}">
    <div class="masa">
        <div class="duz" style="--or:{{ $viewer[$chosen->id]['oran'] }}"><x-kapak :edition="$chosen" :title="$title" :width="960" :lazy="$lazy"/></div>
        @if ($has3d)<canvas tabindex="0" role="img" aria-label="{{ str_replace(':ad', $title, t('onizleme.gorunum')) }}"></canvas>@endif
        <p class="ipucu" hidden></p>
    </div>
    {{-- Düğmeler baştan yer tutar; kitap hazır olunca kapak yerinden oynamaz --}}
    <div @class(['kumanda', 'simgeli' => $simge]) @if (! $has3d) hidden @endif>
        <button type="button" @class(['ac', 'sdugme' => $simge, 'dugme' => ! $simge]) @if (! $viewer[$chosen->id]['sayfalar']) hidden @endif>@if ($simge){!! App\Support\Icons::svg('kitap') !!}<span>{{ $texts['ac'] }}</span><i>{!! App\Support\Icons::svg('ok') !!}</i>@else{{ $texts['ac'] }}@endif</button>
        <span class="cevir" hidden><button type="button" class="yon geri" aria-label="{{ $texts['onceki'] }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button><output class="sayfa" aria-live="polite"></output><button type="button" class="yon ileri" aria-label="{{ $texts['sonraki'] }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button></span>
        <button type="button" class="kucuk arka">@if ($simge){!! App\Support\Icons::svg('dondur') !!}<span>{{ $texts['arka'] }}</span>@else{{ $texts['arka'] }}@endif</button>
        <button type="button" class="kucuk kapat" hidden>@if ($simge){!! App\Support\Icons::svg('kapat') !!}<span>{{ $texts['kapat'] }}</span>@else{{ $texts['kapat'] }}@endif</button>
        <button type="button" class="kucuk ses" aria-pressed="false" @if (! $viewer[$chosen->id]['sayfalar']) hidden @endif>@if ($simge){!! App\Support\Icons::svg('ses') !!}<span>{{ $texts['ses_kapali'] }}</span>@else{{ $texts['ses_kapali'] }}@endif</button>
        <button type="button" class="kucuk buyutec" aria-pressed="false" hidden>@if ($simge){!! App\Support\Icons::svg('buyutec') !!}<span>{{ $texts['buyutec'] }}</span>@else{{ $texts['buyutec'] }}@endif</button>
        <button type="button" class="kucuk buyut" aria-pressed="false">@if ($simge){!! App\Support\Icons::svg('buyut') !!}<span>{{ $texts['buyut'] }}</span>@else{{ $texts['buyut'] }}@endif</button>
    </div>
</section>
