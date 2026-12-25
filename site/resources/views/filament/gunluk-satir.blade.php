{{-- Günlükte bir işlem: kim, ne yaptı, neyi neyle değiştirdi --}}
@php
    use App\Support\ActivityReader;
    $log = $getRecord();
    [$name, $tone, $icon] = ActivityReader::EVENTS[$log->event] ?? [$log->event, 'giris', \Filament\Support\Icons\Heroicon::InformationCircle];
    $b = ActivityReader::badge($log->user_name);
    $changes = ActivityReader::changes($log);
    $fresh = $log->event === 'created';
    $first = array_slice($changes, 0, 3);
@endphp
<div class="gl-satir">
    <span class="gl-kim" data-ton="{{ $b['ton'] }}" aria-hidden="true">{{ $b['harf'] }}<i data-tur="{{ $tone }}">{{ \Filament\Support\generate_icon_html($icon) }}</i></span>
    <div class="gl-orta">
        <p><b>{{ $log->user_name }}</b> <time datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->format('H.i') }}</time></p>
        <p class="gl-ne">{{ ActivityReader::what($log) }}</p>
        @if ($first)
            <dl class="gl-fark">
                @foreach ($first as $c)
                    <div><dt>{{ $c['alan'] }}</dt><dd>@if (! $fresh)<del>{{ \Illuminate\Support\Str::limit($c['eski'] ?? 'boştu', 70) }}</del> <span aria-hidden="true">→</span> @endif<ins>{{ \Illuminate\Support\Str::limit($c['yeni'] ?? 'boşaltıldı', 90) }}</ins></dd></div>
                @endforeach
            </dl>
            @if (count($changes) > 3)<p class="gl-daha">ve {{ count($changes) - 3 }} bilgi daha</p>@endif
        @endif
    </div>
    <p class="gl-etiket"><span data-tur="{{ $tone }}">{{ $name }}</span><small>{{ ActivityReader::area($log) }}</small></p>
</div>
