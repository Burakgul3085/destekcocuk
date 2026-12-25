<?php

namespace App\Support;

use App\Enums\CommentStatus;
use App\Enums\Stock;
use App\Enums\SubmissionStatus;
use App\Enums\SubscriberStatus;
use App\Filament\Pages\ClickReportPage;
use App\Filament\Pages\Prices;
use App\Filament\Pages\Translations;
use App\Filament\Pages\VisitReportPage;
use App\Filament\Resources\Books\BookResource;
use App\Filament\Resources\BookSets\BookSetResource;
use App\Filament\Resources\Comments\CommentResource;
use App\Filament\Resources\People\PersonResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Series\SeriesResource;
use App\Filament\Resources\Submissions\SubmissionResource;
use App\Filament\Resources\Subscribers\SubscriberResource;
use App\Filament\Support\ShopFields;
use App\Models\ActivityLog;
use App\Models\AgeGroup;
use App\Models\Book;
use App\Models\BookSet;
use App\Models\Comment;
use App\Models\Edition;
use App\Models\FormSubmission;
use App\Models\Person;
use App\Models\Post;
use App\Models\Series;
use App\Models\Subscriber;
use App\Models\TranslationState;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Panelin açılış sayfasındaki bilgiler. Her sayı veritabanından gelir; bilgi yoksa yok denir. */
class PanelSummary
{
    public readonly VisitReport $visits;

    public readonly ClickReport $clicks;

    public function __construct(private readonly User $user, public readonly int $days)
    {
        $from = today()->subDays($days - 1)->toDateString();
        $this->visits = VisitReport::between($from, null);
        $this->clicks = ClickReport::between($from, null);
    }

    public function greeting(): string
    {
        $hour = now()->hour;

        return match (true) {
            $hour >= 5 && $hour < 11 => 'Günaydın',
            $hour >= 11 && $hour < 18 => 'İyi günler',
            $hour >= 18 && $hour < 23 => 'İyi akşamlar',
            default => 'İyi geceler',
        }.', '.$this->user->name;
    }

    /** @return array{ziyaretci: int, tiklama: int, gelen: int} */
    public function today(): array
    {
        $day = today()->toDateString();

        return ['ziyaretci' => VisitReport::between($day, $day)->totals()['ziyaretci'], 'tiklama' => ClickReport::between($day, $day)->totals()['toplam'], 'gelen' => (int) $this->received(today(), today()->addDay())->sum()];
    }

    /** @return list<array{ad: string, sayi: int, onceki: int, seri: Collection<int, array<string, mixed>>, url: ?string, simge: Heroicon}> */
    public function cards(): array
    {
        return once(function () {
            [$v, $c, $before] = [$this->visits->totals(), $this->clicks->totals(), $this->visits->previous()];
            $received = $this->received($this->visits->from, $this->visits->to->addDay());
            $period = ['bas' => $this->visits->from->toDateString(), 'son' => $this->visits->to->toDateString()];

            return [
                ['ad' => 'Ziyaretçi', 'sayi' => $v['ziyaretci'], 'onceki' => $v['onceki'], 'seri' => $this->visits->series(), 'url' => VisitReportPage::getUrl($period), 'simge' => Heroicon::OutlinedUsers],
                ['ad' => 'Sayfa görüntüleme', 'sayi' => $v['goruntuleme'], 'onceki' => $v['onceki_goruntuleme'], 'seri' => $this->visits->series('views'), 'url' => VisitReportPage::getUrl($period), 'simge' => Heroicon::OutlinedEye],
                ['ad' => 'Satın Al tıklaması', 'sayi' => $c['toplam'], 'onceki' => $c['onceki'], 'seri' => $this->clicks->series(), 'url' => ClickReportPage::getUrl($period), 'simge' => Heroicon::OutlinedShoppingCart],
                ['ad' => 'Başvuru, yorum ve üyelik', 'sayi' => $received->sum(), 'onceki' => $this->received($before->from, $before->to->addDay())->sum(),
                    'seri' => $this->visits->series()->map(fn ($day) => ['sayi' => (int) ($received[$day['tarih']->toDateString()] ?? 0)] + $day), 'url' => null, 'simge' => Heroicon::OutlinedChatBubbleLeftRight],
            ];
        });
    }

    /** Okurdan gelenler: form başvurusu, yorum, onaylanan bülten üyeliği @return Collection<string, int> gün => sayı */
    private function received(\DateTimeInterface $from, \DateTimeInterface $before): Collection
    {
        $all = collect();
        foreach ([[FormSubmission::class, 'created_at'], [Comment::class, 'created_at'], [Subscriber::class, 'confirmed_at']] as [$class, $column]) {
            foreach ($class::query()->where($column, '>=', $from)->where($column, '<', $before)->selectRaw("date({$column}) as gun, count(*) as n")->groupBy('gun')->toBase()->pluck('n', 'gun') as $day => $n) {
                $all[$day] = ($all[$day] ?? 0) + (int) $n;
            }
        }

        return $all;
    }

    /**
     * İlgilenilmesi gerekenler; bitenlerin yalnız adı kalır.
     *
     * @return array{isler: list<array{ad: string, not: string, sayi: ?int, url: ?string, simge: Heroicon, acil: bool}>, tamam: list<string>}
     */
    public function tasks(): array
    {
        return once(function () {
            $tasks = array_map(fn ($p) => ['ad' => $p[0], 'not' => $p[1], 'sayi' => null, 'url' => $p[2] ?? null, 'simge' => Heroicon::OutlinedExclamationTriangle, 'acil' => true], Health::problems($this->user));
            $done = [];
            $live = fn (Builder $q) => $q->withoutTrashed();
            $filter = fn (string $name) => ['filters' => [$name => ['isActive' => 1]]];
            $all = [
                ['Okunmamış başvuru', 'Gelen mesajlar bölümünde sizi bekliyor.', FormSubmission::where('status', SubmissionStatus::Fresh)->count(), SubmissionResource::getUrl(), Heroicon::OutlinedInbox, 'Başvurular'],
                ['Onay bekleyen yorum', 'Onaylamadan sitede görünmez.', Comment::where('status', CommentStatus::Pending)->count(), CommentResource::getUrl(), Heroicon::OutlinedChatBubbleLeftRight, 'Yorumlar'],
                ['Çıkış günü gelen ön sipariş', 'Kitap çıktıysa durumunu “Satışta” yapın.', Edition::where('stock', Stock::Preorder)->whereHas('book', fn ($q) => $live($q)->whereDate('released_on', '<=', today()))->count(), Prices::getUrl(), Heroicon::OutlinedCalendarDays, 'Ön siparişler'],
                ['Bilgisi eksik kitap', 'Kapağı, fiyatı ya da Dükkan adresi yok.', Book::whereHas('editions', fn ($q) => $q->incomplete())->count(), BookResource::getUrl('index', $filter('missing')), Heroicon::OutlinedBookOpen, 'Kitap bilgileri'],
                ['Fiyatı uzun süredir değişmeyen kitap', ShopFields::STALE_DAYS.' gündür aynı. Dükkan’la karşılaştırın.', Edition::whereHas('book', $live)->whereNotNull('price')->where('price_updated_at', '<', now()->subDays(ShopFields::STALE_DAYS))->count(), Prices::getUrl($filter('stale')), Heroicon::OutlinedBanknotes, 'Fiyatlar'],
                ['Çevirisi eksik içerik', 'İngilizcesine bakın.', TranslationState::whereIn('status', Translations::ATTENTION)->count(), Translations::getUrl(), Heroicon::OutlinedLanguage, 'Çeviriler'],
            ];
            foreach ($all as [$name, $note, $count, $url, $icon, $area]) {
                $count ? $tasks[] = ['ad' => $name, 'not' => $note, 'sayi' => $count, 'url' => $url, 'simge' => $icon, 'acil' => false] : $done[] = $area;
            }

            return ['isler' => $tasks, 'tamam' => $done];
        });
    }

    /** Karşılama bölümündeki rafta duran son kitaplar @return Collection<int, array{ad: string, kapak: string, url: string}> */
    public function shelf(): Collection
    {
        return $this->newest(4)->filter(fn ($b) => $b['kapak'])->values();
    }

    /** @return Collection<int, array{ad: string, kapak: ?string, alt: string, url: string}> */
    public function newest(int $limit): Collection
    {
        return once(fn () => Book::published()->newest()->with(['visibleEditions.front', 'authors'])->limit(6)->get()
            ->map(fn (Book $b) => ['ad' => $b->title, 'kapak' => $b->visibleEditions->first(fn ($e) => $e->front)?->front->url(400), 'alt' => $b->authors->pluck('name')->join(', '), 'url' => BookResource::getUrl('edit', ['record' => $b])]))->take($limit);
    }

    /** Dönemin en çok bakılan kitapları @return Collection<int, array{ad: string, sayi: int, pay: float, kapak: ?string, alt: string}> */
    public function topBooks(int $limit = 6): Collection
    {
        $all = max(1, $this->visits->totals()['ziyaretci']);
        $rows = $this->visits->pages('kitap')->where('silindi', false)->sortByDesc('ziyaretci')->take($limit);

        return VisitReport::withPictures($rows)->map(fn ($p) => ['ad' => $p['ad'], 'sayi' => $p['ziyaretci'], 'pay' => $p['ziyaretci'] / $all * 100, 'kapak' => $p['kapak'], 'alt' => $p['tiklama'] ? "{$p['tiklama']} Satın Al tıklaması" : ''])->values();
    }

    /** Sitedeki kitaplar satışta mı, ön siparişte mi @return Collection<int, array{ad: string, sayi: int, pay: float}> */
    public function stock(): Collection
    {
        $rows = Edition::where('is_published', true)->whereHas('book', fn ($q) => $q->withoutTrashed()->published())->selectRaw('stock, count(*) as n')->groupBy('stock')->toBase()->pluck('n', 'stock');
        $total = max(1, $rows->sum());

        return collect(Stock::cases())->map(fn (Stock $s) => ['ad' => $s->getLabel(), 'sayi' => $n = (int) ($rows[$s->value] ?? 0), 'pay' => $n / $total * 100])->filter(fn ($r) => $r['sayi'])->values();
    }

    /** Yaş gruplarındaki kitap sayısı; bir kitap iki gruba girebilir @return Collection<int, array{ad: string, sayi: int, pay: float}> */
    public function ages(): Collection
    {
        $total = max(1, Book::published()->count());

        return AgeGroup::withCount(['books' => fn ($q) => $q->withoutTrashed()->published()])->orderBy('sort')->orderBy('id')->get()
            ->map(fn (AgeGroup $a) => ['ad' => $a->label(), 'sayi' => (int) $a->books_count, 'pay' => $a->books_count / $total * 100])->values();
    }

    /**
     * Sitedeki baskıların bilgileri ne kadar tam; eksik olan azsa adı da yazılır.
     *
     * @return array{toplam: int, satirlar: list<array{ad: string, sayi: int, eksik: Collection<int, array{ad: string, url: string}>}>}
     */
    public function completeness(): array
    {
        $editions = Edition::where('is_published', true)->whereHas('book', fn ($q) => $q->withoutTrashed()->published())->with('book')->withCount('pages')->get();
        $checks = [
            'Ön kapak' => fn (Edition $e) => $e->front_id !== null,
            'Arka kapak' => fn (Edition $e) => $e->back_id !== null,
            'Sırt görseli' => fn (Edition $e) => $e->spine_id !== null,
            'Ön izleme sayfaları' => fn (Edition $e) => $e->pages_count > 0,
            'Fiyat' => fn (Edition $e) => $e->price !== null,
            'Dükkan adresi' => fn (Edition $e) => filled($e->shop_url),
            'ISBN' => fn (Edition $e) => filled($e->isbn),
            'Tanıtım yazısı' => fn (Edition $e) => filled(trim(strip_tags((string) $e->description))) || filled(trim(strip_tags((string) ($e->book->description['tr'] ?? '')))),
        ];

        return ['toplam' => $editions->count(), 'satirlar' => array_map(function (string $name, \Closure $ok) use ($editions) {
            [$full, $missing] = $editions->partition($ok);

            return ['ad' => $name, 'sayi' => $full->count(), 'eksik' => $missing->values()->map(fn (Edition $e) => ['ad' => $e->book->title, 'url' => BookResource::getUrl('edit', ['record' => $e->book_id])])];
        }, array_keys($checks), $checks)];
    }

    /** @return list<array{ad: string, sayi: int, not: string, url: string, simge: Heroicon}> */
    public function contents(): array
    {
        $draft = fn (int $n) => $n ? "{$n} tanesi yayında değil" : 'Hepsi yayında';
        $count = function (string $class) use ($draft) {
            $live = $class::published()->count();

            return [$live, $live || $class::count() ? $draft($class::count() - $live) : 'Henüz eklenmedi'];
        };
        $rows = [['Kitap', ...$count(Book::class), BookResource::getUrl(), Heroicon::OutlinedBookOpen], ['Blog yazısı', ...$count(Post::class), PostResource::getUrl(), Heroicon::OutlinedNewspaper],
            ['Yazar ve çizer', $people = Person::listed()->count(), ($hidden = Person::count() - $people) ? "{$hidden} kişi listede değil" : ($people ? 'Hepsi sitede' : 'Henüz eklenmedi'), PersonResource::getUrl(), Heroicon::OutlinedUserGroup],
            ['Seri', ...$count(Series::class), SeriesResource::getUrl(), Heroicon::OutlinedRectangleStack], ['Set', ...$count(BookSet::class), BookSetResource::getUrl(), Heroicon::OutlinedGift],
            ['Bülten üyesi', $members = Subscriber::where('status', SubscriberStatus::Active)->count(), $members ? 'E-postasını onaylayanlar' : 'Henüz üye yok', SubscriberResource::getUrl(), Heroicon::OutlinedEnvelope]];

        return array_map(fn ($r) => array_combine(['ad', 'sayi', 'not', 'url', 'simge'], $r), $rows);
    }

    /** Son işlemler; günlüğü yalnız süper yönetici görebilir @return ?Collection<int, ActivityLog> */
    public function activity(int $limit = 5): ?Collection
    {
        return $this->user->can('viewAny', ActivityLog::class) ? ActivityLog::whereNotIn('event', ['login', 'logout'])->latest('id')->limit($limit)->get() : null;
    }
}
