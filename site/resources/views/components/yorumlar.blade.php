{{-- Onaylı yorumlar ve yorum formu; gönderilen yorum panelde onay bekler. mektup: blogda yorumlar kâğıt not gibi durur; kapak: kitap sayfasında davetin yanındaki kitap (baskı) --}}
@props(['subject', 'mektup' => false, 'kapak' => null])
@php
    $state = request()->query('yorum');
    $comments = $subject->approvedComments;
    $open = $subject->commentsOpen();
    $empty = $comments->isEmpty();
    $invite = $kapak && $open && $empty;
    $shown = 4; // fazlası "bütün yorumlar" düğmesinin arkasında durur
@endphp
@if ($open || ! $empty)
    <section @class(['yorumlar', 'yorumsuz' => $empty, 'kapali' => ! $open, 'mektuplar' => $mektup, 'davetli' => $invite]) id="yorumlar" aria-labelledby="yorumlar-baslik">
        <header class="yorumbas">
            <h2 id="yorumlar-baslik">{{ t('yorum.baslik') }}@if (! $empty)<span class="yorumsayi">{{ $comments->count() }}</span>@endif</h2>
            @if (! $empty && $open)<p>{{ t('yorum.alt') }}</p>@endif
        </header>
        <div class="yorumiki">
            @if ($invite)
                <div class="davet">
                    <span class="davetkitap" aria-hidden="true"><x-kapak :edition="$kapak" :title="$subject->label()"/></span>
                    <h3>{{ t('yorum.ilk') }}</h3>
                    <p>{{ t('yorum.ilk_not') }}</p>
                </div>
            @endif
            @if (! $empty)
                <div class="yorumliste">
                    @foreach ($comments->take($shown) as $comment)<x-yorum :comment="$comment"/>@endforeach
                    @if ($mektup && $open && $comments->count() < $shown)<a class="bosnot jsli" href="#yorum-ad"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>{{ t('yorum.bos_not') }}</a>@endif
                    @if ($comments->count() > $shown)
                        <details class="tumyorumlar">
                            <summary class="kucuk">{{ str_replace(':n', $comments->count() - $shown, t('yorum.tumu')) }}</summary>
                            @foreach ($comments->skip($shown) as $comment)<x-yorum :comment="$comment"/>@endforeach
                        </details>
                    @endif
                </div>
            @endif
            @if ($open)
                <div class="yorumkart">
                    <div class="tesekkur" role="status" tabindex="-1" @if ($state !== 'alindi') hidden @endif>
                        @if ($kapak)<span class="davetkitap" aria-hidden="true"><x-kapak :edition="$kapak" :title="$subject->label()"/></span>@else<img src="/gorsel/ordek.webp" alt="" width="520" height="440" loading="lazy">@endif
                        <p>{{ t('yorum.alindi') }}</p>
                        <a class="kucuk" href="{{ url()->current() }}#yorumlar" data-yeni>{{ t('yorum.yeni') }}</a>
                    </div>
                    <form class="yorumform" method="post" action="{{ lroute('comments.store', ['type' => $subject::commentType(), 'id' => $subject->getKey()]) }}" data-gidiyor="{{ t('yorum.gidiyor') }}" data-hata="{{ t('yorum.hata') }}" @if ($state === 'alindi') hidden @endif>
                        <div class="yorumformbas" @if ($invite) hidden @endif>
                            @if ($empty && ! $kapak)<img src="/gorsel/ordek.webp" alt="" width="520" height="440" loading="lazy">@endif
                            <div>
                                <h3>{{ $empty && ! $invite ? t('yorum.ilk') : t('yorum.yaz') }}</h3>
                                <p>{{ $empty && ! $invite ? t('yorum.ilk_not') : t('yorum.onay_not') }}</p>
                            </div>
                        </div>
                        <div class="yalan">
                            <label for="yorum-ad">{{ t('yorum.ad') }}</label>
                            <input id="yorum-ad" name="ad" required minlength="2" maxlength="40" autocomplete="given-name" aria-describedby="yorum-ad-not yorum-ad-h" value="{{ $state ? old('ad') : '' }}">
                            <small id="yorum-ad-not">{{ t('yorum.ad_not') }}</small>
                            <small class="hatali" id="yorum-ad-h" data-hata-icin="ad" hidden></small>
                        </div>
                        <div class="yalan">
                            <label for="yorum-metin">{{ t('yorum.metin') }}</label>
                            <textarea id="yorum-metin" name="yorum" rows="5" required minlength="3" maxlength="1500" aria-describedby="yorum-metin-h" data-sayac>{{ $state ? old('yorum') : '' }}</textarea>
                            <div class="yorumalti">
                                <small class="hatali" id="yorum-metin-h" data-hata-icin="yorum" hidden></small>
                                <small class="sayac" aria-hidden="true"><span>0</span> / 1500</small>
                            </div>
                        </div>
                        <p class="tuzak" aria-hidden="true"><label for="yorum-site">Site</label><input id="yorum-site" name="site" tabindex="-1" autocomplete="off"></p>
                        <div class="yalan">
                            <label class="onay"><input type="checkbox" name="yetiskin" value="1" required aria-describedby="yorum-yetiskin-h"><span>{{ t('yorum.yetiskin') }}</span></label>
                            <small class="hatali" id="yorum-yetiskin-h" data-hata-icin="yetiskin" hidden></small>
                        </div>
                        <p class="cevap" role="status" @if ($state === 'hata') data-hatali @else hidden @endif>@if ($state === 'hata'){{ session('yorum_hata', t('yorum.hata')) }}@endif</p>
                        <div class="yorumgonder">
                            <button class="dugme">{{ t('yorum.gonder') }}</button>
                            @if ($empty)<small>{{ t('yorum.onay_not') }}</small>@endif
                        </div>
                    </form>
                </div>
            @endif
        </div>
    </section>
@endif
