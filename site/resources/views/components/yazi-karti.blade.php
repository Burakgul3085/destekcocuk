{{-- Blog yazısı kartı --}}
@props(['post', 'lazy' => true, 'level' => 'h3'])
@php($tone = App\Support\Theme::tones($post->cover?->color)[1])
<article><a href="{{ lroute('posts.show', $post->slug) }}">
    <span class="resim" style="background:{{ $tone }}">@if ($post->cover)<img src="{{ $post->cover->url(960) }}" alt="" width="{{ $post->cover->width }}" height="{{ $post->cover->height }}" @if ($lazy) loading="lazy" @endif>@else<img class="yedek" src="/gorsel/sahne/yigin.webp" alt="" width="640" height="524" loading="lazy">@endif</span>
    <span class="ust2">@if ($post->category){{ $post->category->label() }} · @endif{{ str_replace(':sayi', $post->minutes(), t('blog.dakika')) }}</span>
    <{{ $level }}>{{ $post->label() }}</{{ $level }}>
    <p>{{ $post->summary() }}</p>
</a></article>
