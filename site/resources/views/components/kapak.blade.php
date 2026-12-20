{{-- Kapak görseli; kapağı girilmemiş kitapta adı yazılı düz kapak --}}
@props(['edition', 'title', 'width' => 480, 'lazy' => true])
@if ($edition?->front)
    <img src="{{ $edition->front->url($width) }}" @if ($edition->front->sizes) srcset="{{ collect([480, 960])->filter(fn ($w) => isset($edition->front->sizes[$w]))->map(fn ($w) => $edition->front->url($w)." {$w}w")->join(', ') ?: $edition->front->url() }}" sizes="(max-width:760px) 45vw, 22vw" @endif
        alt="" width="{{ $edition->front->width }}" height="{{ $edition->front->height }}" @if ($lazy) loading="lazy" decoding="async" @else fetchpriority="high" decoding="sync" @endif>
@else
    <span class="kapaksiz">{{ $title }}</span>
@endif
