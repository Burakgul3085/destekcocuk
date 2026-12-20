@php($tones = App\Support\Theme::tones($series->color ?: $series->books->first()->tones()[2]))
<x-site :title="$series->name" :description="$series->localized('description')" :image="$series->books->first()->edition()->front?->url(960)" :seo="$series" :schema="[App\Support\Seo::series($series), App\Support\Seo::breadcrumbs([t('menu.series') => lroute('series.index'), $series->name => lroute('series.show', $series->slug)])]" class="seridetay" :style="App\Support\Theme::toneCss($tones)">
    <section class="seri">
        <div class="seriyazi">
            <p class="yol"><a href="{{ lroute('series.index') }}">{{ t('menu.series') }}</a></p>
            <h1>{{ $series->name }}</h1>
            @if ($series->localized('description'))<p>{!! nl2br(e($series->localized('description'))) !!}</p>@endif
        </div>
        <x-yelpaze :books="$series->books"/>
    </section>
    <section class="raf">
        <x-kesik :colors="['color-mix(in oklab,var(--ana) 62%,#fff)', 'color-mix(in oklab,var(--ana) 82%,#fff)', 'var(--ana)']"/>
        <h2>{{ t('seri.kitaplar') }}</h2>
        <ul class="kitaplar izgara">@foreach ($series->books as $book)<x-kitap :book="$book" :no="$book->series_no"/>@endforeach</ul>
    </section>
</x-site>
