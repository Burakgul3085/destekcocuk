{{-- Yazar ve çizerlerin masal evi: her pencere bir kişinin odası, dokununca ışığı yanar (resources/js/ev.js).
     3D yoksa aynı ev düz çizilir ve yine çalışır; betik hiç yoksa balonlar açık durur. --}}
@props(['b'])
@php
    use App\Support\Icons;
    $people = $b['people'];
    $n = $people->count();
@endphp
<div class="masalev" data-ev style="--sutun:{{ $n > 6 ? 4 : ($n === 4 ? 2 : min($n, 3)) }};--dar:{{ min($n, 2) }}">
    <img class="susay" src="/gorsel/ay.webp" alt="" width="520" height="520" loading="lazy">
    <canvas aria-hidden="true"></canvas>
    <div class="evbas">
        <h2>{{ $b['bolum']->text('baslik') ?: t('menu.people') }}</h2>
        @if ($b['bolum']->text('metin'))<p>{{ $b['bolum']->text('metin') }}</p>@endif
    </div>
    <div class="evgovde">
        <span class="evcati" aria-hidden="true"></span>
        <ul class="odalar">
            @foreach ($people as $i => $person)
                @php
                    $roles = $person->books->pluck('pivot.role')->unique()->map(fn ($r) => $r === 'author' ? 'yazar' : 'cizer')->when($person->translations_count, fn ($c) => $c->push('cevirmen'))->values();
                    $books = $person->books->unique('id')->take(4);
                @endphp
                <li data-rol="{{ $roles->join(' ') }}" data-sakin="{{ ['ordek', 'tilki', 'ayi', 'baykus'][$person->id % 4] }}">
                    <button type="button" class="oda" aria-expanded="false" aria-controls="balon-{{ $b['bolum']->id }}-{{ $i }}" aria-label="{{ str_replace(':ad', $person->name, t('ev.oda')) }}">
                        <span @class(['pencere', 'foto' => $person->photo])>
                            @if ($person->photo)<img src="{{ $person->photo->url(480) }}" alt="" loading="lazy" width="{{ $person->photo->width }}" height="{{ $person->photo->height }}">
                            @else<img src="/gorsel/sahne/{{ ['ordek', 'tilki', 'ayi', 'baykus'][$person->id % 4] }}.webp" alt="" loading="lazy" width="460" height="560">@endif
                        </span>
                    </button>
                    <p class="odaad"><strong>{{ $person->name }}</strong><span>{{ $roles->map(fn ($r) => t("kisi.{$r}"))->join(', ') }}</span></p>
                    <div class="balon" id="balon-{{ $b['bolum']->id }}-{{ $i }}">
                        <q>{{ $person->localized('quote') ?: str_replace(':ad', $person->name, t('ev.merhaba')) }}</q>
                        @if ($books->isNotEmpty())
                            <p class="balkitaplar">@foreach ($books as $book)<a class="balkitap" href="{{ lroute('books.show', $book->slug) }}" data-ton="{{ $book->tones()[3] }}" style="--ton:{{ $book->tones()[3] }}" aria-label="{{ $book->label() }}" title="{{ $book->label() }}"><x-kapak :edition="$book->edition()" :title="$book->label()"/></a>@endforeach</p>
                        @endif
                        <a class="sdugme" href="{{ $person->url() }}" aria-label="{{ $person->name }}: {{ t('ev.gir') }}"><span>{{ t('ev.gir') }}</span><i>{!! Icons::svg('ok') !!}</i></a>
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="evkapi" aria-hidden="true"></div>
    </div>
    <div class="evalt">
        <p class="evsayac jsli" role="status" data-sayac="{{ t('ev.sayac') }}" data-bitti="{{ t('ev.bitti') }}">{{ t('ev.ipucu') }}</p>
        <div>
            <button type="button" class="sdugme ikinci hepsi jsli"><span class="yak">{!! Icons::svg('gunes') !!}{{ t('ev.hepsi') }}</span><span class="sondur">{!! Icons::svg('ay') !!}{{ t('ev.sondur') }}</span></button>
            <a class="sdugme" href="{{ lroute('people.index') }}"><span>{{ t('ana.tum_kisiler') }}</span><i>{!! Icons::svg('ok') !!}</i></a>
        </div>
    </div>
</div>
