{{-- Yazar ve çizerlerin evi: her pencere bir kişi --}}
@props(['people'])
<div class="apartman">
    <div class="cati" aria-hidden="true"></div>
    <ul>
        @foreach ($people as $i => $person)
            @php
                $roles = $person->books->pluck('pivot.role')->unique()->map(fn ($r) => t($r === 'author' ? 'kisi.yazar' : 'kisi.cizer'))->when($person->translations_count, fn ($c) => $c->push(t('kisi.cevirmen')));
            @endphp
            <li style="--i:{{ $i % 6 }}"><a href="{{ $person->url() }}">
                <span @class(['pencere', 'foto' => $person->photo])>
                    @if ($person->photo)<img src="{{ $person->photo->url(480) }}" alt="" loading="lazy" width="{{ $person->photo->width }}" height="{{ $person->photo->height }}">
                    @else<img src="/gorsel/sahne/{{ ['ordek', 'tilki', 'ayi', 'baykus'][$person->id % 4] }}.webp" alt="" loading="lazy" width="460" height="560">@endif
                    <span class="perde"></span><span class="perde sag"></span>
                </span>
                <span class="pervaz"><strong>{{ $person->name }}</strong><span>{{ $roles->join(', ') }}</span></span>
                @if ($person->localized('quote'))<q>{{ $person->localized('quote') }}</q>@endif
            </a></li>
        @endforeach
    </ul>
</div>
