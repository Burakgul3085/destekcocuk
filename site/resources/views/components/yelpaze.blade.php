{{-- Kapakların yelpaze gibi açılması: seri ve setlerde --}}
@props(['books', 'link' => true])
@php($books = $books->take(5)->values())
<div class="yelpaze" data-ilerle style="--n:{{ $books->count() }}">
    @foreach ($books as $i => $book)
        <{{ $link ? 'a' : 'span' }} class="kart" style="--i:{{ $i }};--ton:{{ $book->tones()[3] }}" @if ($link) href="{{ lroute('books.show', $book->slug) }}" aria-label="{{ $book->label() }}" @endif><x-kapak :edition="$book->edition()" :title="$book->label()" :width="960"/></{{ $link ? 'a' : 'span' }}>
    @endforeach
</div>
