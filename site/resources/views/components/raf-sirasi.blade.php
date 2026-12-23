{{-- Kişinin kitapları, sayıya göre dolan düzen: üçe kadar yan yana geniş kartlar, dörtten sonra sıraları eşit dolan raflar --}}
@props(['books'])
@php
    $n = $books->count();
    $sutun = max(4, (int) ceil($n / max(1, ceil($n / 6)))); // en kalabalık sıra kaç kitapsa o kadar sütun: sıra hep dolar
    $styles = $n > 3 ? App\Support\Rows::styles($n, [6, 5, 4, 3, 2]) : [];
@endphp
<ul @class(['kitaplar', 'asiliraf' => $n > 3, 'azkitap' => $n <= 3]) @if ($n > 3) data-adet="{{ $sutun }}" @endif>
    @foreach ($books->values() as $i => $book)<x-kitap :book="$book" :transition="false" :yer="$styles[$i] ?? null"/>@endforeach
</ul>
