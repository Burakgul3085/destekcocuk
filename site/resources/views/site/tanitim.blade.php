{{-- Tanıtım sayfası (Hakkımızda): üstte en yeni kapaklarla açılan kâğıt kitap, altında panelde dizilen bölümler (App\Support\Showcase) --}}
@php
    use App\Support\Blocks;
    use App\Support\Theme;
    $lang = fn (?array $value) => Blocks::language($value);
    $img = fn (string $file) => "/gorsel/sahne/{$file}.webp";
    // [resim, en, boy, x, derinlik, genişlik, yerden yükseklik]: kitabın eninin yüzdesi, orta 0
    $cut = [
        ['gunes', 520, 520, 27, -25, 14, 28.500], ['bulut1', 640, 265, -30, -24, 18, 32], ['bulut2', 640, 265, 4, -26, 16, 33],
        ['kasaba1', 1100, 978, -23, -20, 33, 0], ['kasaba2', 1100, 978, 24, -20, 33, 0], ['agac1', 440, 640, -42, -13, 9, 0], ['cam1', 440, 680, 42, -13, 9, 0],
        ['agac3', 440, 640, -39.5, 6, 8.5, 0], ['cam2', 440, 680, 40.500, 5, 8, 0], ['kulube', 420, 476, 34, 17, 10.500, 0], ['cali', 420, 210, -35, 18, 13, 0], ['cicek', 440, 322, 18, 23, 9, 0], ['balon', 480, 744, -37, 10, 9.500, 24],
    ];
    $spot = [[1, -7, 19], [-17.500, 0, 17], [20, 3, 17], [-28, 14, 14], [-9, 20, 13]];
@endphp
<x-site :title="$page->label()" :description="$page->localized('description') ?: ($page->localized('summary') ?: App\Support\Showcase::summary($page))" class="tanitimsayfa" script="resources/js/tanitim.js" :index="! $draft" :seo="$page" :style="Theme::toneCss(Theme::tones(Theme::color('sea')))">
    @if ($draft)<p class="taslak">{{ t('blog.taslak') }}</p>@endif
    <article>
        <header class="tanitimbas">
            <div class="tanitimyazi">
                <h1 lang="{{ $lang($page->title) }}">{{ $page->label() }}</h1>
                @if ($page->localized('summary'))<p lang="{{ $lang($page->summary) }}">{!! nl2br(e($page->localized('summary'))) !!}</p>@endif
            </div>
            <div class="popkitap" aria-hidden="true"><div class="psahne"><div class="pdunya">
                <i class="pgolge"></i>
                <div class="pyari sol"><i class="pkap"></i><i class="ptahta"></i><i class="pyaprak"></i></div>
                <div class="pyari sag"><i class="pkap"></i><i class="ptahta"></i><i class="pyaprak"></i></div>
                @foreach ($cut as $i => [$file, $w, $h, $x, $z, $size, $up])
                    <span @class(['pdik', 'asili' => $up]) style="--x:{{ $x }};--z:{{ $z }};--w:{{ $size }};--y:{{ $up }};--i:{{ $i }}"><img src="{{ $img($file) }}" alt="" width="{{ $w }}" height="{{ $h }}"></span>
                @endforeach
                @foreach ($covers as $i => $book)
                    @php [$x, $z, $size] = $spot[$i]; @endphp
                    <span class="pdik pkapak" style="--x:{{ $x }};--z:{{ $z }};--w:{{ $size }};--y:0;--i:{{ 6 + $i * 2 }};--d:{{ $x / -2.2 }}deg;--ton:{{ $book->tones()[3] }}"><x-kapak :edition="$book->edition()" :title="$book->label()" :lazy="false"/></span>
                @endforeach
            </div></div></div>
        </header>
        <x-govde :blocks="$blocks"/>
    </article>
</x-site>
