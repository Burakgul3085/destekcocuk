@php
    $link = fn (array $change) => lroute('books.index', array_filter(array_merge($filters, $change), filled(...)));
    $selects = array_filter(Arr::only($options, ['tur', 'seri', 'kisi', 'dil', 'durum']));
    $active = Arr::except($filters, ['sirala', 'yas']);
@endphp
<x-site :title="t('liste.baslik')" :description="t('liste.aciklama')" :index="! $filters && $books->currentPage() === 1" class="raflar">
    <section class="raf">
        <div class="rafbas">
            <h1>{{ t('liste.baslik') }}</h1>
            @if ($options['yas'])
                <nav class="suzgec" aria-label="{{ t('liste.yas') }}">
                    <a href="{{ $link(['yas' => null]) }}" @if (! isset($filters['yas'])) aria-current="true" @endif>{{ t('liste.hepsi') }}</a>
                    @foreach ($options['yas'] as $slug => $label)
                        <a href="{{ $link(['yas' => $slug]) }}" @if (($filters['yas'] ?? null) === $slug) aria-current="true" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
            @endif
        </div>
        <form class="secim" action="{{ lroute('books.index') }}">
            @foreach (Arr::only($filters, ['yas', 'q']) as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach
            @foreach ($selects as $name => $list)
                <label><span>{{ t("liste.{$name}") }}</span>
                    <select name="{{ $name }}"><option value="">{{ t('liste.hepsi') }}</option>
                        @foreach ($list as $value => $label)
                            <option value="{{ $value }}" @selected(($filters[$name] ?? null) === (string) $value)>{{ $label }}</option>
                        @endforeach
                    </select></label>
            @endforeach
            <label><span>{{ t('liste.sirala') }}</span>
                <select name="sirala">
                    @if (isset($filters['q']))<option value="">{{ t('sirala.ilgili') }}</option>@endif
                    @foreach (App\Support\Catalog::SORTS as $sort)
                        <option value="{{ $sort === 'yeni' && ! isset($filters['q']) ? '' : $sort }}" @selected(($filters['sirala'] ?? (isset($filters['q']) ? '' : 'yeni')) === $sort)>{{ t("sirala.{$sort}") }}</option>
                    @endforeach
                </select></label>
            <button class="kucuk jssiz">{{ t('liste.uygula') }}</button>
        </form>
        <div class="sonuc" aria-live="polite">
            <p>{{ str_replace(':sayi', $books->total(), t($books->total() === 1 ? 'liste.bir' : 'liste.sayi')) }}</p>
            @foreach ($active as $name => $value)
                <a class="etiket" href="{{ $link([$name => null]) }}">{{ $name === 'q' ? "“{$value}”" : $options[$name][$value] }}<span class="gizli">: {{ t('liste.kaldir') }}</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></a>
            @endforeach
        </div>
        @if ($books->isEmpty())
            <div class="bosraf">
                <img src="{{ asset('gorsel/ordek.webp') }}" alt="" width="260" height="220">
                <h2>{{ t($filters ? 'liste.yok' : 'liste.bos') }}</h2>
                @if ($filters)
                    <p>{{ t('liste.yok_metin') }}</p>
                    <a class="dugme koyu" href="{{ lroute('books.index') }}">{{ t('liste.temizle') }}</a>
                @endif
            </div>
        @else
            <ul class="kitaplar izgara">
                @foreach ($books as $book)
                    <x-kitap :book="$book" :language="$filters['dil'] ?? null" :lazy="$loop->index > 3"/>
                @endforeach
            </ul>
            {{ $books->links('components.sayfalama') }}
        @endif
    </section>
</x-site>
