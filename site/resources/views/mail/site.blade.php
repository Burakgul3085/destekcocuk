{{-- Posta programları eski usul tablo ve satır içi biçim ister --}}
@php
    use App\Support\Settings;
    use App\Support\Theme;
    $sea = App\Support\Theme::color('sea'); $deep = App\Support\Theme::color('deep'); $main = App\Support\Theme::color('primary'); $ink = App\Support\Theme::color('ink');
    $font = "font-family:'Trebuchet MS',Verdana,Arial,sans-serif";
    $address = collect(Settings::get('contact.addresses'))->pluck('adres')->filter()->first();
@endphp
<!doctype html>
<html lang="{{ $language }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light only"><title>{{ $title }}</title></head>
<body style="margin:0;padding:0;background:#E9F1F4;-webkit-text-size-adjust:100%">
@if ($preheader)<div style="display:none;max-height:0;overflow:hidden;opacity:0">{{ $preheader }}</div>@endif
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#E9F1F4"><tr><td align="center" style="padding:28px 12px">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:18px;overflow:hidden">
    <tr><td align="center" style="background:{{ $sea }};padding:22px 24px"><a href="{{ lroute('home', [], $language) }}" style="{{ $font }};font-size:26px;font-weight:bold;text-decoration:none;color:{{ Theme::textOn($sea) }}">{{ Settings::get('site.name') }}</a></td></tr>
    <tr><td style="background:{{ $main }};height:6px;line-height:6px;font-size:0">&nbsp;</td></tr>
    <tr><td style="padding:32px 34px 12px;{{ $font }};font-size:17px;line-height:1.6;color:{{ $ink }}">
        @foreach ($parts as $p)
            @switch($p[0])
                @case('baslik')<h1 style="margin:0 0 18px;font-size:27px;line-height:1.25;color:{{ $ink }}">{{ $p[1] }}</h1>@break
                @case('yazi')<p style="margin:0 0 20px">{!! nl2br(e($p[1])) !!}</p>@break
                @case('kucuk')<p style="margin:0 0 20px;font-size:14px;line-height:1.5;color:#4F5A6C">{!! nl2br(e($p[1])) !!}</p>@break
                @case('dugme')<table role="presentation" cellpadding="0" cellspacing="0" style="margin:6px 0 26px"><tr><td style="background:{{ $main }};border-radius:12px"><a href="{{ $p[2] }}" style="display:inline-block;padding:14px 26px;{{ $font }};font-size:17px;font-weight:bold;text-decoration:none;color:{{ Theme::textOn($main) }}">{{ $p[1] }}</a></td></tr></table>@break
                @case('tablo')<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 22px;border-top:1px solid #DCE6EA">@foreach ($p[1] as [$name, $value])<tr><td style="padding:12px 0;border-bottom:1px solid #DCE6EA;{{ $font }};font-size:16px;line-height:1.5;color:{{ $ink }}"><span style="font-size:14px;color:#4F5A6C">{{ $name }}</span><br>{!! nl2br(e($value)) !!}</td></tr>@endforeach</table>@break
                @case('html')<div style="margin:0 0 22px">{!! $p[1] !!}</div>@break
                @case('gorsel')<p style="margin:0 0 24px"><img src="{{ $p[1] }}" alt="{{ $p[2] }}" width="532" style="display:block;width:100%;height:auto;border-radius:12px">@if ($p[3])<span style="display:block;margin-top:8px;font-size:14px;color:#4F5A6C">{{ $p[3] }}</span>@endif</p>@break
                @case('alinti')<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 24px"><tr><td style="background:#E6F5F2;border-radius:14px;padding:20px 24px;{{ $font }};font-size:20px;line-height:1.4;font-weight:bold;color:{{ $ink }}">{!! nl2br(e($p[1])) !!}@if ($p[2])<br><span style="font-size:15px;font-weight:normal">{{ $p[2] }}</span>@endif</td></tr></table>@break
                @case('kitaplar')
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 14px">
                        @foreach (array_chunk($p[1], 2) as $pair)
                            <tr>@foreach ($pair as $book)<td width="50%" valign="top" align="center" style="padding:0 10px 22px;{{ $font }};font-size:16px;line-height:1.35"><a href="{{ $book['adres'] }}" style="text-decoration:none;color:{{ $ink }}">@if ($book['kapak'])<img src="{{ $book['kapak'] }}" alt="" width="170" style="display:block;margin:0 auto 10px;width:170px;max-width:100%;height:auto;border-radius:4px">@endif<b>{{ $book['ad'] }}</b>@if ($book['fiyat'])<br>{{ $book['fiyat'] }}@endif</a></td>@endforeach @if (count($pair) === 1)<td width="50%">&nbsp;</td>@endif</tr>
                        @endforeach
                    </table>@break
            @endswitch
        @endforeach
    </td></tr>
    <tr><td align="center" style="background:{{ $deep }};padding:22px 28px;{{ $font }};font-size:14px;line-height:1.6;color:{{ Theme::textOn($deep) }}">
        {{ Settings::text('site.company') }}@if ($address)<br>{{ preg_replace('/\s+/u', ' ', $address) }}@endif
        @if ($leave)<br><a href="{{ $leave }}" style="color:{{ Theme::textOn($deep) }}">{{ t('posta.cikis') }}</a>@endif
    </td></tr>
</table>
</td></tr></table>
</body>
</html>
