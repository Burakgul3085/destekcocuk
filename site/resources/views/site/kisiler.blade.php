@php
    use App\Support\Rows;
    $n = $people->count();
    $places = Rows::place($n, 4);
    $styles = Rows::styles($n, [4, 3, 2]);
    $roles = $people->flatMap->roles()->countBy();
@endphp
<x-site :title="t('menu.people')" :description="t('kisi.aciklama')" class="agacsayfa" script="resources/js/kisiler.js">
    <section class="hikagac" data-agac style="--kisi:{{ $n }}">
        <div class="agacgok" aria-hidden="true"><img class="ag-ay" src="/gorsel/ay.webp" alt="" width="520" height="520"><img class="ag-bulut1" src="/gorsel/sahne/gecebulut.webp" alt=""><img class="ag-bulut2" src="/gorsel/sahne/gecebulut.webp" alt=""></div>
        <div class="agactac" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></div>
        <canvas aria-hidden="true"></canvas>
        <header class="agacbas">
            <h1>{{ t('menu.people') }}</h1>
            <p>{{ t($n ? 'agac.metin' : 'agac.bos') }}</p>
            @if ($roles->count() > 1)
                <div class="agacsuz jsli" role="group" aria-label="{{ t('agac.goster') }}">
                    <button type="button" data-rol="" aria-pressed="true">{{ t('agac.hepsi') }}<span>{{ $n }}</span></button>
                    @foreach (['yazar', 'cizer', 'cevirmen'] as $role)
                        @if ($roles->get($role))<button type="button" data-rol="{{ $role }}" aria-pressed="false">{{ t("agac.{$role}") }}<span>{{ $roles[$role] }}</span></button>@endif
                    @endforeach
                </div>
            @endif
        </header>
        <div class="agacgovde">
            <span class="agackutuk" aria-hidden="true"></span>
            @if ($n)
                <ul class="agacevler">
                    @foreach ($people as $i => $person)
                        <li style="{{ $styles[$i] }}"><x-agac-ev :person="$person" :renk="($places[$i]['no'] + 2 * $places[$i]['sira']) % 4"/></li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
</x-site>
