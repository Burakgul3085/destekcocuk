{{-- Eksi, sayı, artı. Düğmeleri resources/js/toplu.js çalıştırır; betik yoksa yalnız sayı kutusu kalır --}}
@props(['label', 'value' => '', 'name' => null])
<span {{ $attributes->class('adet') }}><button type="button" class="jsli" data-adim="-1" aria-label="{{ t('toplu.azalt') }}">−</button><input @if ($name) name="{{ $name }}" @endif value="{{ $value }}" inputmode="numeric" maxlength="5" autocomplete="off" aria-label="{{ $label }}"><button type="button" class="jsli" data-adim="1" aria-label="{{ t('toplu.artir') }}">+</button></span>
