{{-- Onaylı yorumlar ve yorum formu; gönderilen yorum panelde onay bekler --}}
@props(['subject'])
@php($state = request()->query('yorum'))
@if ($subject->commentsOpen() || $subject->approvedComments->isNotEmpty())
    <section class="yorumlar" id="yorumlar">
        <h2>{{ t('yorum.baslik') }}</h2>
        <div class="yorumiki">
            <div>
                @forelse ($subject->approvedComments as $comment)
                    <article class="yorum" lang="{{ $comment->locale }}"><p>{!! nl2br(e($comment->body)) !!}</p><footer><strong>{{ $comment->name }}</strong><time datetime="{{ $comment->created_at->toDateString() }}">{{ $comment->created_at->translatedFormat('j F Y') }}</time></footer></article>
                @empty
                    <p class="ilkyorum">{{ t('yorum.ilk') }}</p>
                @endforelse
            </div>
            @if ($subject->commentsOpen())
                <form class="yorumform" method="post" action="{{ lroute('comments.store', ['type' => $subject::commentType(), 'id' => $subject->getKey()]) }}" data-gidiyor="{{ t('yorum.gidiyor') }}" data-hata="{{ t('yorum.hata') }}">
                    <h3>{{ t('yorum.yaz') }}</h3>
                    <p class="cevap" role="status" @if (! in_array($state, ['alindi', 'hata'], true)) hidden @endif @if ($state === 'hata') data-hatali @endif>@if ($state === 'alindi'){{ t('yorum.alindi') }}@elseif ($state === 'hata'){{ session('yorum_hata', t('yorum.hata')) }}@endif</p>
                    <label for="yorum-ad">{{ t('yorum.ad') }}</label>
                    <input id="yorum-ad" name="ad" required minlength="2" maxlength="40" autocomplete="given-name" aria-describedby="yorum-ad-not" value="{{ $state ? old('ad') : '' }}">
                    <small id="yorum-ad-not">{{ t('yorum.ad_not') }}</small>
                    <label for="yorum-metin">{{ t('yorum.metin') }}</label>
                    <textarea id="yorum-metin" name="yorum" rows="5" required minlength="3" maxlength="1500">{{ $state ? old('yorum') : '' }}</textarea>
                    <p class="tuzak" aria-hidden="true"><label for="yorum-site">Site</label><input id="yorum-site" name="site" tabindex="-1" autocomplete="off"></p>
                    <label class="onay"><input type="checkbox" name="yetiskin" value="1" required><span>{{ t('yorum.yetiskin') }}</span></label>
                    <button class="dugme">{{ t('yorum.gonder') }}</button>
                </form>
            @endif
        </div>
    </section>
@endif
