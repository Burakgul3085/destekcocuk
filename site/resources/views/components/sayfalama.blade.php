@if ($paginator->hasPages())
    <nav class="sayfalama" aria-label="{{ t('liste.sayfalar') }}">
        @if ($paginator->onFirstPage())
            <span class="yon" aria-hidden="true" data-kapali><svg viewBox="0 0 24 24"><path d="M15 5l-7 7 7 7"/></svg></span>
        @else
            <a class="yon" rel="prev" href="{{ $paginator->previousPageUrl() }}" aria-label="{{ t('liste.onceki') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></a>
        @endif
        <span>{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a class="yon" rel="next" href="{{ $paginator->nextPageUrl() }}" aria-label="{{ t('liste.sonraki') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></a>
        @else
            <span class="yon" aria-hidden="true" data-kapali><svg viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"/></svg></span>
        @endif
    </nav>
@endif
