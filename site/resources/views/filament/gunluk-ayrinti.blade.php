@php
    use App\Support\ActivityReader;
    [$name, $tone] = ActivityReader::EVENTS[$log->event] ?? [$log->event, 'giris'];
    $b = ActivityReader::badge($log->user_name);
    $changes = ActivityReader::changes($log);
    $fresh = $log->event === 'created';
@endphp
<div class="gl-ayrinti">
    <div class="gl-ust">
        <span class="gl-kim" data-ton="{{ $b['ton'] }}" aria-hidden="true">{{ $b['harf'] }}</span>
        <div><b>{{ $log->user_name }}</b><small>{{ $log->user ? $log->user->role->getLabel() : ActivityReader::nobody($log->user_name) }}</small></div>
        <span class="gl-tur" data-tur="{{ $tone }}">{{ $name }}</span>
    </div>
    <p class="gl-ne">{{ ActivityReader::what($log) }}</p>
    <dl class="gl-kunye">
        <div><dt>Ne zaman</dt><dd>{{ $log->created_at->locale('tr')->isoFormat('D MMMM YYYY dddd') }}, {{ $log->created_at->format('H.i') }}</dd></div>
        <div><dt>Bölüm</dt><dd>{{ ActivityReader::area($log) }}</dd></div>
        @if ($log->ip)<div><dt>İnternet adresi (IP)</dt><dd>{{ $log->ip }}</dd></div>@endif
    </dl>
    @if ($url)<p><a class="gl-ac" href="{{ $url }}">Kaydı panelde aç</a></p>@elseif ($log->subject_id && ! in_array($log->event, ['deleted', 'purged'], true) && $log->subject_type !== 'ui_text' && $log->subject_type !== 'mail_account')<p class="gl-not">Bu kayıt sonradan silinmiş.</p>@endif
    @if ($changes)
        <h3>{{ $fresh ? 'Girilen bilgiler' : 'Neyi değiştirdi?' }}</h3>
        <ul>
            @foreach ($changes as $c)
                @php [$old, $new] = $c['eski'] !== null && $c['yeni'] !== null ? ActivityReader::marked($c['eski'], $c['yeni']) : [$c['eski'], $c['yeni']]; @endphp
                <li>
                    <b>{{ $c['alan'] }}</b>
                    @if (! $fresh)<p class="gl-eski"><small>Önce</small>@if ($c['eski'] === null)<em>Boştu</em>@else{{ $old }}@endif</p>@endif
                    <p class="gl-yeni">@if (! $fresh)<small>Sonra</small>@endif @if ($c['yeni'] === null)<em>Boşaltıldı</em>@else{{ $new }}@endif</p>
                </li>
            @endforeach
        </ul>
    @elseif ($log->event === 'updated')
        <p class="gl-not">Bu işlemde ayrıntı tutulmamış.</p>
    @endif
</div>
