{{-- Hikâye ağacındaki bir ev: penceresinde kişi, altında tahta tabelası. Çatı görevini anlatır (kitap, boya kalemi, dünya).
     3D ağaç (resources/js/agac.js) aynı kutunun üstüne çizilir; o yoksa evin resmi durur. --}}
@props(['person', 'renk' => 0, 'soz' => true, 'level' => 'h2', 'etiket' => null])
@php
    $roles = $person->roles();
    $resident = $person->resident();
    $quote = $soz ? $person->localized('quote') : null;
    $books = $soz ? $person->books->unique('id')->take(4) : collect();
@endphp
<a {{ $attributes->class('agacev') }} href="{{ $person->url() }}" data-rol="{{ $roles->join(' ') }}" data-renk="{{ $renk }}" data-sakin="{{ $resident['ad'] }}">
    <span @class(['ev', 'foto' => $person->photo])>
        <span class="evici"><img src="{{ $person->photo?->url(480) ?? $resident['resim'] }}" alt="" loading="lazy" decoding="async"></span>
        <img class="evresim" src="/gorsel/agac/{{ $roles->first() ?? 'yazar' }}{{ $renk }}.webp" alt="" loading="lazy" decoding="async" width="560" height="620">
    </span>
    <span class="evtabela">
        @if ($etiket)<small>{{ $etiket }}</small>@endif
        <{{ $level }} style="--uz:{{ $person->longestWord() }}">{{ $person->name }}</{{ $level }}>
        <span>{{ $roles->map(fn ($r) => t("kisi.{$r}"))->join(', ') }}</span>
    </span>
    @if ($quote || $books->isNotEmpty())
        <span class="evbalon">
            @if ($quote)<q>{{ $quote }}</q>@endif
            @if ($books->isNotEmpty())<span class="evkitap" aria-hidden="true">@foreach ($books as $book)<span style="--ton:{{ $book->tones()[3] }}"><x-kapak :edition="$book->edition()" :title="$book->label()"/></span>@endforeach</span>@endif
        </span>
    @endif
</a>
