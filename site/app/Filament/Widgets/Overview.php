<?php

namespace App\Filament\Widgets;

use App\Enums\CommentStatus;
use App\Enums\SubmissionStatus;
use App\Filament\Pages\ClickReportPage;
use App\Filament\Pages\Prices;
use App\Filament\Pages\Translations;
use App\Filament\Pages\TrashPage;
use App\Filament\Pages\VisitReportPage;
use App\Filament\Resources\Books\BookResource;
use App\Filament\Resources\Comments\CommentResource;
use App\Filament\Resources\Submissions\SubmissionResource;
use App\Filament\Support\ShopFields;
use App\Models\Book;
use App\Models\Comment;
use App\Models\Edition;
use App\Models\FormSubmission;
use App\Models\TranslationState;
use App\Support\ClickReport;
use App\Support\Trash;
use App\Support\VisitReport;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class Overview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $live = Book::published()->count();
        $incomplete = Book::whereHas('editions', fn ($q) => $q->incomplete())->count();
        $stale = Edition::whereHas('book', fn ($q) => $q->withoutTrashed())->whereNotNull('price')->where('price_updated_at', '<', now()->subDays(ShopFields::STALE_DAYS))->count();

        $waiting = Comment::where('status', CommentStatus::Pending)->count();

        $fresh = FormSubmission::where('status', SubmissionStatus::Fresh)->count();

        $visits = VisitReport::between(null, null)->totals();
        $today = VisitReport::between(today()->toDateString(), null)->totals()['ziyaretci'];
        $english = TranslationState::whereIn('status', Translations::ATTENTION)->count();

        return [
            Stat::make('Ziyaretçi, son 30 gün', number_format($visits['ziyaretci'], 0, ',', '.'))->description("Bugün {$today}, raporu aç")->url(VisitReportPage::getUrl()),
            Stat::make('Okunmamış başvuru', $fresh)->description($fresh ? 'Gelen kutusunu açın' : 'Hepsi okundu')->url(SubmissionResource::getUrl()),
            Stat::make('Onay bekleyen yorum', $waiting)->description($waiting ? 'Okuyup onaylayın' : 'Hepsi okundu')->url(CommentResource::getUrl()),
            Stat::make('Sitedeki kitap', $live)->description(Book::count() - $live.' kitap yayında değil')->url(BookResource::getUrl()),
            Stat::make('Satın Al tıklaması', ClickReport::between(null, null)->totals()['toplam'])->description('Son 30 gün, raporu aç')->url(ClickReportPage::getUrl()),
            Stat::make('Bilgisi eksik kitap', $incomplete)->description('Kapak, fiyat ya da Dükkan adresi yok')->url(BookResource::getUrl('index', ['filters' => ['missing' => ['isActive' => 1]]])),
            Stat::make(ShopFields::STALE_DAYS.' gündür aynı fiyat', $stale)->description('Dükkan’la karşılaştırın')->url(Prices::getUrl(['filters' => ['stale' => ['isActive' => 1]]])),
            Stat::make('Çevirisi eksik içerik', $english)->description($english ? 'İngilizcesine bakın' : 'Hepsi tamam')->url(Translations::getUrl()),
            Stat::make('Çöp kutusunda', Trash::items(auth()->user())->count())->description(Trash::DAYS.' gün sonra silinir')->url(TrashPage::getUrl()),
        ];
    }
}
