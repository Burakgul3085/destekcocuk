@props(['b'])
<div class="blogbas"><h2>{{ $b['bolum']->text('baslik') ?: t('menu.posts') }}</h2><a class="metinlink" href="{{ lroute('posts.index') }}">{{ t('ana.tum_yazilar') }}</a></div>
@if ($b['bolum']->text('metin'))<p class="bolumyazi">{{ $b['bolum']->text('metin') }}</p>@endif
<div @class(['yaziizgara', 'tek' => $b['posts']->count() === 1])>@foreach ($b['posts'] as $post)<x-yazi-karti :post="$post"/>@endforeach</div>
