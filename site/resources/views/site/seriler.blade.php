<x-site :title="t('menu.series')" :description="t('seri.aciklama')" class="derin">
    <section class="seriler">
        <h1>{{ t('menu.series') }}</h1>
        @forelse ($series as $s)
            <article class="serisatir">
                <x-yelpaze :books="$s->books"/>
                <div>
                    <h2><a href="{{ lroute('series.show', $s->slug) }}">{{ $s->name }}</a></h2>
                    @if ($s->localized('description'))<p>{{ Str::limit($s->localized('description'), 220) }}</p>@endif
                    <a class="dugme" href="{{ lroute('series.show', $s->slug) }}">{{ str_replace(':sayi', $s->books->count(), t($s->books->count() === 1 ? 'seri.bir' : 'seri.incele')) }}</a>
                </div>
            </article>
        @empty
            <p>{{ t('seri.bos') }}</p>
        @endforelse
    </section>
</x-site>
