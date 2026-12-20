@props(['b'])
@php
    use App\Support\Viewer;
    $e = $b['edition'];
    $title = $e->title ?: $b['book']->label();
    $viewer = [$e->id => Viewer::edition($b['book'], $e)];
    $texts = Viewer::texts();
@endphp
<x-inceleme :chosen="$e" :viewer="$viewer" :title="$title" :texts="$texts" :lazy="true"/>
<div class="icyazi">
    <h2>{{ $b['bolum']->text('baslik') ?: $title }}</h2>
    @if ($b['bolum']->text('metin'))<p>{{ $b['bolum']->text('metin') }}</p>@endif
    <p><a class="metinlink" href="{{ lroute('books.show', $b['book']->slug) }}">{{ $title }}: {{ t('ana.kitaba_git') }}</a></p>
</div>
<script type="application/json" id="kitap-veri">{!! Js::encode(['secili' => $e->id, 'baskilar' => $viewer, 'metin' => $texts]) !!}</script>
