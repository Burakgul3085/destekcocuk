{{-- Seri: kitaplar kâğıt denizde yüzer, ördek kitaptan kitaba zıplar (resources/js/yuzen.js).
     3D yoksa ya da hareket kapalıysa aynı liste sabit durur; bağlantılar her iki halde de buradaki listedir. --}}
@props(['b'])
@php
    $s = $b['series'];
    $books = $s->books->take(12)->values();
    $count = $s->books->count();
    $order = $books->pluck('series_no');
    $numbered = $order->every(fn ($no) => $no > 0) && $order->unique()->count() === $books->count();
@endphp
<div class="seridunya" data-yuzen style="{{ App\Support\Theme::toneCss($b['tonlar']) }}">
    <div class="yuzensu"><x-kesik :colors="['color-mix(in oklab,var(--t4) 35%,var(--t3))', 'color-mix(in oklab,var(--t3) 35%,var(--t2))', 'color-mix(in oklab,var(--t2) 55%,var(--t1))']"/></div>
    <canvas aria-hidden="true"></canvas>
    <div class="yuzenyazi">
        <p class="yuzenetiket">{!! App\Support\Icons::svg('yildiz') !!}{{ str_replace(':sayi', $count, t($count === 1 ? 'seri.etiket_bir' : 'seri.etiket')) }}</p>
        <h2>{{ $b['bolum']->text('baslik') ?: $s->name }}</h2>
        @if ($text = $b['bolum']->text('metin') ?: $s->localized('description'))<p>{{ Str::limit($text, 180) }}</p>@endif
        <p class="dugmeler"><a class="sdugme" href="{{ lroute('series.show', $s->slug) }}">{!! App\Support\Icons::svg('kitap') !!}<span>{{ $b['bolum']->text('dugme') ?: str_replace(':sayi', $count, t($count === 1 ? 'seri.bir' : 'seri.incele')) }}</span><i>{!! App\Support\Icons::svg('ok') !!}</i></a></p>
    </div>
    <ul class="yuzenler">
        @foreach ($books as $i => $book)
            @php($no = $numbered ? $book->series_no : $i + 1)
            <li data-no="{{ $no }}" data-ad="{{ $book->label() }}" data-ton="{{ $book->tones()[3] }}" style="--ton:{{ $book->tones()[3] }}"><a href="{{ lroute('books.show', $book->slug) }}">
                <span class="yuzenkapak"><x-kapak :edition="$book->edition()" :title="$book->label()"/><i aria-hidden="true">{{ $no }}</i></span>
                <span class="yuzenad"><strong>{{ $book->label() }}</strong>@if ($book->ageGroups->isNotEmpty())<span>{{ $book->ageGroups->map->label()->join(', ') }}</span>@endif</span>
            </a></li>
        @endforeach
    </ul>
    <p class="oklar yuzenok jsli" hidden><button type="button" class="yon" data-ray="-1" aria-label="{{ t('ana.onceki') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button><button type="button" class="yon" data-ray="1" aria-label="{{ t('ana.sonraki') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button></p>
    <button type="button" class="yuzenordek" aria-label="{{ t('seri.ordek') }}" hidden></button>
</div>
