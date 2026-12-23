{{-- Büyük kitap: her seri bir çift sayfa. Kitabı ve sayfadan kalkan kitapları resources/js/defter.js çizer, sayfa değiştirmeyi seriler.js yapar.
     3D yoksa sayfalar düz kâğıt gibi durur; JavaScript yoksa bütün seriler alt alta gelir. --}}
@php
    use App\Support\Icons;
    use App\Support\Rows;
    use App\Support\Theme;
    $most = 12; // sayfaya sığan kitap sayısı; fazlası serinin kendi sayfasında
@endphp
<x-site :title="t('menu.series')" :description="t('seri.aciklama')" class="serisayfa" script="resources/js/seriler.js" :style="$series->isNotEmpty() ? Theme::toneCss($series->first()->tones()) : null">
    <section class="defterlik">
        <header class="kitapcibas">
            <h1>{{ t('menu.series') }}</h1>
            <p>{{ t($series->isEmpty() ? 'seri.bos' : 'seri.giris') }}</p>
        </header>
        @if ($series->isNotEmpty())
            <div class="defter" data-defter>
                @if ($series->count() > 1)
                    <div class="defterust">
                    <nav class="defterayrac" aria-label="{{ t('menu.series') }}"><ul>@foreach ($series as $s)<li style="{{ Theme::toneCss($s->tones()) }}"><a href="#seri-{{ $s->slug }}" @if ($loop->first) aria-current="true" @endif>{{ $s->name }}</a></li>@endforeach</ul></nav>
                    <div class="deftercevir jsli"><button type="button" class="yon geri" aria-label="{{ t('seri.onceki') }}" disabled><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button><output aria-live="polite">1 / {{ $series->count() }}</output><button type="button" class="yon ileri" aria-label="{{ t('seri.sonraki') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button></div>
                    </div>
                @endif
                <div class="defterkitap">
                    <canvas aria-hidden="true"></canvas>
                    @foreach ($series as $s)
                        @php
                            $shown = $s->books->take($most);
                            [$wideRows, $phoneRows] = [$shown->count() > 5 ? 2 : 1, (int) ceil($shown->count() / ($shown->count() > 6 ? 4 : 3))];
                            [$wide, $phone] = [Rows::stand($shown->count(), $wideRows), Rows::stand($shown->count(), $phoneRows)];
                            $facts = array_filter([$s->countLabel(), $s->ages()->join(', ')]);
                        @endphp
                        <article @class(['defteryaprak', 'secili' => $loop->first]) id="seri-{{ $s->slug }}" data-seri="{{ json_encode($s->shelf($most), JSON_UNESCAPED_UNICODE) }}" style="{{ Theme::toneCss($s->tones()) }}">
                            <div @class(['defteryazi', 'uzunad' => mb_strlen($s->name) > 34])>
                                <h2><a href="{{ lroute('series.show', $s->slug) }}">{{ $s->name }}</a></h2>
                                @if ($s->localized('description'))<p>{{ Str::limit(trim(preg_replace('/\s+/u', ' ', $s->localized('description'))), 200, '…', true) }}</p>@endif
                                <p class="defterbilgi">{{ join(' · ', $facts) }}</p>
                                <a class="dugme" href="{{ lroute('series.show', $s->slug) }}">{{ str_replace(':sayi', $s->books->count(), t($s->books->count() === 1 ? 'seri.bir' : 'seri.incele')) }}</a>
                            </div>
                            <div class="defterresim" style="--ds:{{ $phoneRows }}">
                                <ul class="deftersira" style="--gn:{{ $wide[0][2] }};--gs:{{ $wideRows }};--dn:{{ $phone[0][2] }};--ds:{{ $phoneRows }}">
                                    @foreach ($shown as $i => $book)
                                        @php $shelf = App\Support\Viewer::shelf($book, $book->edition()); @endphp
                                        <li style="--gx:{{ $wide[$i][0] }};--gy:{{ $wide[$i][1] }};--dx:{{ $phone[$i][0] }};--dy:{{ $phone[$i][1] }};--or:{{ $shelf['oran'] }};--ton:{{ $shelf['ton'][3] }}"><a href="{{ lroute('books.show', $book->slug) }}" aria-label="{{ $book->series_no ? str_replace(':no', $book->series_no, t('seri.kacinci')).': ' : '' }}{{ $book->label() }}"><x-kapak :edition="$book->edition()" :title="$book->label()" :lazy="! $loop->parent->first"/></a>@if ($book->series_no)<b aria-hidden="true">{{ $book->series_no }}</b>@endif</li>
                                    @endforeach
                                </ul>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        @endif
    </section>
</x-site>
