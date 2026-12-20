{{-- Tek onaylı yorum: adın baş harfi, ad, tarih, metin --}}
@props(['comment'])
<article class="yorum" lang="{{ $comment->locale }}">
    <header><span class="harf" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($comment->name), 0, 1)) }}</span><strong>{{ $comment->name }}</strong><time datetime="{{ $comment->created_at->toDateString() }}">{{ $comment->created_at->translatedFormat('j F Y') }}</time></header>
    <p>{!! nl2br(e($comment->body)) !!}</p>
</article>
