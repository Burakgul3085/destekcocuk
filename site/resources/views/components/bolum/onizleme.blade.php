{{-- Ağaç altında okuma saati: kitap viewer.js'te, çevresindeki orman okuma.js'te. Orman kurulamazsa kitap tek başına çalışır. --}}
@props(['b'])
@php
    use App\Support\Icons;
    use App\Support\Viewer;
    $e = $b['edition'];
    $title = $e->title ?: $b['book']->label();
    $viewer = [$e->id => Viewer::edition($b['book'], $e)];
    $texts = Viewer::texts();
    $words = collect(['yak', 'sondur', 'yildiz', 'ipucu', 'sayac', 'hepsi', 'bitti', 'bitti_oyunsuz'])->mapWithKeys(fn ($k) => [$k => t("okuma.{$k}")])->all();
@endphp
<div class="okuma">
    <canvas class="ormanlik" aria-hidden="true"></canvas>
    <div class="icyazi">
        <h2>{{ $b['bolum']->text('baslik') ?: $title }}</h2>
        @if ($b['bolum']->text('metin'))<p>{{ $b['bolum']->text('metin') }}</p>@endif
    </div>
    <ol class="yildizlik" aria-hidden="true" hidden></ol>
    <x-inceleme :chosen="$e" :viewer="$viewer" :title="$title" :texts="$texts" :lazy="true" :simge="true"/>
    <div class="okumaalt">
        <p class="okumanot" aria-live="polite"></p>
        <p class="dugmeler">
            <button type="button" class="sdugme bastan" hidden>{!! Icons::svg('dondur') !!}<span>{{ t('okuma.bastan') }}</span></button>
            <a class="sdugme ikinci" href="{{ lroute('books.show', $b['book']->slug) }}" aria-label="{{ $title }}: {{ t('ana.kitaba_git') }}">{!! Icons::svg('sayfa') !!}<span>{{ t('ana.kitaba_git') }}</span></a>
        </p>
    </div>
    <button type="button" class="okumafener" aria-pressed="false" aria-label="{{ t('okuma.yak') }}" hidden><span aria-hidden="true">{{ t('okuma.ip') }}</span></button>
    <button type="button" class="okumaordek" aria-label="{{ t('seri.ordek') }}" hidden></button>
</div>
<script type="application/json" id="kitap-veri">{!! Js::encode(['secili' => $e->id, 'baskilar' => $viewer, 'metin' => $texts]) !!}</script>
<script type="application/json" id="okuma-veri">{!! Js::encode(['tema' => $b['tema'], 'oyun' => $b['oyun'], 'metin' => $words]) !!}</script>
