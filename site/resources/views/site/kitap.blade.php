@php
    $title = $chosen->title ?: $book->label();
    $tones = $book->tones($chosen);
    $languages = $book->visibleEditions->countBy('language');
    $has3d = $book->visibleEditions->contains(fn ($e) => $e->front_id !== null);
    $person = fn ($p) => '<a href="'.e($p->url()).'">'.e($p->name).'</a>';
    $mm = fn ($v) => rtrim(rtrim(number_format($v / 10, 1, app()->getLocale() === 'en' ? '.' : ',', ''), '0'), ',.');
    $texts = App\Support\Viewer::texts();
@endphp
<x-site :title="$title" :description="$chosen->description ?: $book->localized('description')" :image="$chosen->front?->url(960)" class="detay" script="resources/js/kitap.js" :index="! $draft" :seo="$book" type="book" :schema="[App\Support\Seo::book($book, $chosen), App\Support\Seo::breadcrumbs([t('menu.books') => lroute('books.index'), $title => lroute('books.show', $book->slug)])]"
    :style="App\Support\Theme::toneCss($tones)">
    @if ($draft)<p class="taslak">{{ t('kitap.taslak') }}</p>@endif
    <div class="oyun">
        <x-kontur/>
        <x-inceleme :chosen="$chosen" :viewer="$viewer" :title="$title" :texts="$texts" :has3d="$has3d"/>
        <section class="kunye">
            <p class="yol"><a href="{{ lroute('books.index') }}">{{ t('menu.books') }}</a>@if ($book->series?->is_published) / <a href="{{ lroute('series.show', $book->series->slug) }}">{{ $book->series->name }}</a>@if ($book->series_no), {{ str_replace(':no', $book->series_no, t('seri.kacinci')) }}@endif @endif</p>
            @if ($book->visibleEditions->count() > 1)
                <nav class="baski" aria-label="{{ t('kitap.baskilar') }}">
                    @foreach ($book->visibleEditions as $e)
                        <a href="{{ lroute('books.show', ['slug' => $book->slug, 'baski' => $e->id]) }}" data-baski="{{ $e->id }}" rel="nofollow" @if ($e->is($chosen)) aria-current="true" @endif>{{ $e->languageLabel() }}@if ($languages[$e->language] > 1 && $e->binding), {{ t("cilt.{$e->binding->value}") }}@endif</a>
                    @endforeach
                </nav>
            @endif
            @foreach ($book->visibleEditions as $e)
                @php
                    $text = $e->description ?: $book->localized('description');
                    $textLang = $e->description ? $e->language : (filled($book->description[app()->getLocale()] ?? null) ? app()->getLocale() : 'tr');
                    $rows = array_filter([
                        'yas' => $book->ageGroups->map(fn ($a) => '<a href="'.e(lroute('books.index', ['yas' => $a->slug])).'">'.e($a->label()).'</a>')->join(', '),
                        'tur' => $book->genres->map(fn ($g) => '<a href="'.e(lroute('books.index', ['tur' => $g->slug])).'">'.e($g->label()).'</a>')->join(', '),
                        'dil' => e($e->languageLabel()), 'sayfa' => e($e->page_count),
                        'boyut' => $e->width_mm && $e->height_mm ? e($mm($e->width_mm).' × '.$mm($e->height_mm).' cm') : null,
                        'cilt' => $e->binding ? e(t("cilt.{$e->binding->value}")) : null, 'cevirmen' => $e->translators->map($person)->join(', '),
                        'ozgun' => e($e->original_title), 'baski' => e(collect([$e->print_no, $e->print_year])->filter()->join(', ')), 'isbn' => e($e->isbn),
                    ], filled(...));
                @endphp
                <div class="bilgiler" data-bilgi="{{ $e->id }}" data-baslik="{{ $e->title ?: $book->label() }}" @if (! $e->is($chosen)) hidden @endif>
                    <h1 @if ($e->title) lang="{{ $e->language }}" @endif>{{ $e->title ?: $book->label() }}</h1>
                    @if ($book->authors->isNotEmpty() || $book->illustrators->isNotEmpty())
                        <p class="kisi">@if ($book->authors->isNotEmpty())<span>{{ t('kitap.yazan') }} {!! $book->authors->map($person)->join(', ') !!}</span>@endif @if ($book->illustrators->isNotEmpty())<span>{{ t('kitap.cizen') }} {!! $book->illustrators->map($person)->join(', ') !!}</span>@endif</p>
                    @endif
                    @if ($e->price !== null || $e->buyable() || $e->stock === App\Enums\Stock::SoldOut)
                        <div class="alis">
                            <x-fiyat :product="$e"/>
                            <x-satin-al :product="$e"/>
                            @if ($e->price !== null)<p class="altnot">{{ t('fiyat.not') }}</p>@endif
                        </div>
                    @endif
                    @if ($text)
                        <div class="tanitim" lang="{{ $textLang }}">@foreach (preg_split('/\R{2,}/', trim($text)) as $part)<p>{!! nl2br(e($part)) !!}</p>@endforeach</div>
                    @endif
                    <dl>@foreach ($rows as $key => $value)<div><dt>{{ t("kunye.{$key}") }}</dt><dd>{!! $value !!}</dd></div>@endforeach</dl>
                </div>
            @endforeach
            @foreach ($book->sets as $set)
                <p class="sette">{{ t('kitap.sette') }} <a href="{{ lroute('sets.show', $set->slug) }}">{{ $set->label() }}</a></p>
            @endforeach
        </section>
    </div>
    @if (! $draft)<x-yorumlar :subject="$book"/>@endif
    @if ($similar->isNotEmpty())
        <section class="benzer">
            <x-kesik :colors="['var(--t1)', 'var(--t0)', '#fff']"/>
            <h2>{{ t('kitap.benzer') }}</h2>
            <ul class="kitaplar izgara">@foreach ($similar as $other)<x-kitap :book="$other"/>@endforeach</ul>
        </section>
    @endif
    @foreach ($book->visibleEditions as $e)
        <div class="altbar" data-bilgi="{{ $e->id }}" @if (! $e->is($chosen)) hidden @endif><x-fiyat :product="$e"/><x-satin-al :product="$e" :short="true"/></div>
    @endforeach
    <script type="application/json" id="kitap-veri">{!! Js::encode(['secili' => $chosen->id, 'baskilar' => $viewer, 'metin' => $texts]) !!}</script>
</x-site>
