{{-- Menü çizilmeden önce çalışır. Az kullanılan başlıklar her sayfada kapalı başlar, yalnız içinde bulunulan başlık açıktır; ötekilerde yöneticinin açıp kapattığı hâl korunur. --}}
@php
    $groups = collect(filament()->getNavigation())->filter(fn ($group) => filled($group->getLabel()));
    $active = $groups->first(fn ($group) => $group->isActive())?->getLabel();
    $rare = $groups->filter(fn ($group) => $group->isCollapsed())->map(fn ($group) => $group->getLabel())->reject(fn ($label) => $label === $active)->values();
@endphp
<script>
    (() => {
        const yer = 'filament:sidebar:collapsed_groups', kapali = @js($rare->all()), acik = @js($active);
        let eski = [];
        try { eski = JSON.parse(localStorage.getItem(yer)) ?? [] } catch (e) {};
        localStorage.setItem(yer, JSON.stringify([...new Set([...(Array.isArray(eski) ? eski : []), ...kapali])].filter((ad) => ad !== acik)));
    })();
</script>
