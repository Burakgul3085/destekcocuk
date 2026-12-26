<?php

namespace App\Filament\Support;

use App\Filament\Auth\EditProfile;
use App\Filament\Pages\ClickReportPage;
use App\Filament\Pages\ContactSettings;
use App\Filament\Pages\FooterSettings;
use App\Filament\Pages\MailSettings;
use App\Filament\Pages\PreviewSettings;
use App\Filament\Pages\Prices;
use App\Filament\Pages\SceneEditor;
use App\Filament\Pages\Security;
use App\Filament\Pages\SeoSettings;
use App\Filament\Pages\SiteInfo;
use App\Filament\Pages\ThemeSettings;
use App\Filament\Pages\Translations;
use App\Filament\Pages\TrashPage;
use App\Filament\Pages\VisitReportPage;
use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Filament\Resources\AgeGroups\AgeGroupResource;
use App\Filament\Resources\Books\BookResource;
use App\Filament\Resources\BookSets\BookSetResource;
use App\Filament\Resources\Colourings\ColouringResource;
use App\Filament\Resources\Comments\CommentResource;
use App\Filament\Resources\Forms\FormResource;
use App\Filament\Resources\Genres\GenreResource;
use App\Filament\Resources\HomeSections\HomeSectionResource;
use App\Filament\Resources\Media\MediaResource;
use App\Filament\Resources\MenuItems\MenuItemResource;
use App\Filament\Resources\Newsletters\NewsletterResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\People\PersonResource;
use App\Filament\Resources\PostCategories\PostCategoryResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Redirects\RedirectResource;
use App\Filament\Resources\Series\SeriesResource;
use App\Filament\Resources\Submissions\SubmissionResource;
use App\Filament\Resources\Subscribers\SubscriberResource;
use App\Filament\Resources\UiTexts\UiTextResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Page as SitePage;
use App\Support\Contact;
use App\Support\Mailing;
use App\Support\SiteSearch;
use App\Support\Trash;
use Closure;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Livewire;

/**
 * Panelin kılavuzu: her ekranın bir cümlelik açıklaması ve sık yapılan işler.
 * Ekranların başlığı altındaki yazı, "Ne yapmak istiyorsunuz?" sayfası ve üstteki arama buradan beslenir.
 */
class PanelGuide
{
    /**
     * Ekran => [açıklaması (null: ekranın kendi yazısı var), sitedeki yeri, arama için öteki adları]
     *
     * @return array<class-string, array{0: ?string, 1: string|Closure|null, 2: string}>
     */
    public static function screens(): array
    {
        return [
            BookResource::class => ['Sitedeki bütün kitaplar. Yeni kitap ekler, bilgilerini, kapağını ve ön izleme sayfalarını buradan değiştirirsiniz.', fn () => lroute('books.index'), 'kapak isbn yayın tanıtım'],
            Prices::class => [null, null, 'tl ücret indirim zam tükendi ön sipariş satışta'],
            SeriesResource::class => ['Birbirinin devamı olan kitaplar. Kitabı seriye eklemek için kitabın kendi sayfasında seriyi seçin.', fn () => lroute('series.index'), 'dizi devam'],
            BookSetResource::class => ['Tek fiyatla birlikte satılan kitap paketleri.', fn () => lroute('sets.index'), 'paket kutulu'],
            PersonResource::class => ['Kitapların arkasındaki kişiler. Fotoğraflarını ve biyografilerini buradan girersiniz.', fn () => lroute('people.index'), 'kişi çevirmen fotoğraf biyografi'],
            GenreResource::class => ['Ziyaretçinin kitap ararken seçtiği türler. Kitabın türünü kitabın kendi sayfasında seçersiniz.', fn () => lroute('books.index'), 'tür kategori'],
            AgeGroupResource::class => ['Ziyaretçinin kitap ararken seçtiği yaşlar. Kitabın yaşını kitabın kendi sayfasında seçersiniz.', fn () => lroute('books.index'), 'yaş kaç yaş'],
            PreviewSettings::class => ['Kitapların sitede çevrilen iç sayfalarının üstüne basılan silik yazı ya da logo.', null, 'filigran koruma kopya ön izleme önizleme'],

            SceneEditor::class => ['Ana sayfa açılınca ilk görünen büyük resim: zemini, çizimleri ve karşılama yazısı.', fn () => lroute('home'), 'anasayfa resim çizim giriş karşılama'],
            HomeSectionResource::class => ['Ana sayfada aşağı indikçe gelen bölümler. Sırasını, yazılarını ve görünüp görünmeyeceğini buradan ayarlarsınız.', fn () => lroute('home'), 'anasayfa bölüm sıra vitrin yeni çıkanlar'],
            PostResource::class => ['Blogda yayımlanan yazılar. “Taslak” olanları yalnız siz görürsünüz.', fn () => lroute('posts.index'), 'haber makale duyuru'],
            PostCategoryResource::class => ['Blog yazılarının konu başlıkları.', fn () => lroute('posts.index'), 'konu blog'],
            PageResource::class => ['Hakkımızda, KVKK, gizlilik gibi sayfalar. Ana sayfa, kitaplar ve blog burada değildir.', null, 'hakkımızda kvkk gizlilik çerez yasal kurumsal'],
            MediaResource::class => ['Siteye yüklenmiş bütün resimler. Kullanılan bir resim yanlışlıkla silinemez.', null, 'resim fotoğraf yükle'],
            ColouringResource::class => ['Çocukların sitede boyadığı resimler. Yeni çizim yükler, adını ve kitabını seçersiniz; alanları program kendisi bulur.', fn () => lroute('colouring.index'), 'boya çizim atölye etkinlik'],

            SubmissionResource::class => ['İletişim ve toplu alım formlarından gelenler. Yalnız yöneticiler görür.', null, 'gelen kutusu başvuru form teklif iletişim'],
            CommentResource::class => ['Okurların yazdığı yorumlar. Siz onaylamadan hiçbiri sitede görünmez.', null, 'yorum onay okur'],
            NewsletterResource::class => ['Bülten üyelerine gönderilen e-postalar. Göndermeden önce kendinize deneme gönderebilirsiniz.', null, 'e-posta mail toplu'],
            SubscriberResource::class => ['Bültene üye olanlar. Üyeler e-postadaki bağlantıyla istedikleri an ayrılabilir.', fn () => Mailing::open() ? lroute('newsletter') : null, 'abone e-posta listesi'],

            VisitReportPage::class => [null, null, 'istatistik ziyaretçi kaç kişi grafik'],
            ClickReportPage::class => [null, null, 'istatistik satış dükkan tıklama grafik'],

            SiteInfo::class => ['Sitenin adı, sloganı ve logosu ile şirketin resmî bilgileri.', null, 'logo slogan ad unvan mersis kep favicon simge'],
            ContactSettings::class => ['Telefon, WhatsApp, e-posta, adres ve çalışma saatleri. İletişim sayfasında ve sitenin en altında görünür.', fn () => Contact::hasPage() ? lroute('contact') : null, 'telefon numara whatsapp e-posta mail adres harita saat tatil'],
            FooterSettings::class => ['Sitenin en altındaki sosyal medya simgeleri, grup markaları ve yazılım künyesi.', null, 'instagram facebook youtube twitter linkedin marka logo künye footer alt bilgi'],
            MenuItemResource::class => ['Sitenin üstündeki ve altındaki bağlantılar. Panelin solundaki menü değil, ziyaretçinin gördüğü menüdür.', fn () => lroute('home'), 'bağlantı link üst alt footer'],
            ThemeSettings::class => ['Bütün sitenin renkleri ve harf biçimleri.', fn () => lroute('home'), 'renk yazı tipi font tema'],
            UiTextResource::class => ['Düğmelerin, başlıkların ve küçük notların yazısı. Değiştirmek istediğiniz yazıyı arama kutusuna yazın.', null, 'metin buton düğme başlık site yazıları'],
            Translations::class => [null, null, 'ingilizce çeviri dil sözlük'],
            FormResource::class => ['İletişim ve toplu alım formlarının soruları ve yeni mesaj gelince e-posta gidecek adresler.', null, 'soru bildirim iletişim toplu alım'],

            UserResource::class => ['Panele girebilen kişiler. Ayrılan birinin hesabını buradan kapatabilirsiniz.', null, 'kullanıcı hesap şifre yetki'],
            TrashPage::class => [null, null, 'sildim silinen geri yükle geri getir'],
            ActivityLogResource::class => ['Kim, ne zaman, neyi değiştirdi? Yalnız süper yönetici görür.', null, 'kayıt geçmiş kim yaptı'],
            Security::class => ['Siteye yapılan şüpheli denemeler ve güvenlik kontrol listesi. Yalnız süper yönetici görür.', null, 'saldırı hacker şüpheli hatalı giriş koruma güvenlik'],
            MailSettings::class => ['Sitenin e-posta gönderdiği hesap. Yanlış girilirse form bildirimleri ve bülten gitmez.', null, 'mail smtp gönderim'],
            SeoSettings::class => ['Sitenin Google’da görünmesi, bağlantı paylaşılınca çıkan resim ve Google Analytics.', null, 'seo analytics arama motoru paylaşım görseli search console'],
            RedirectResource::class => [null, null, 'yönlendirme eski adres bağlantı link bulunamadı'],
        ];
    }

    /**
     * Sık yapılan işler: [ekranı, iş, nasıl yapılır, adresi (null: ekranın kendisi), arama için öteki sözler]
     *
     * @return list<array{0: class-string, 1: string, 2: string, 3: Closure|null, 4: string}>
     */
    private static function jobs(): array
    {
        $page = fn (string $slug) => fn () => ($id = SitePage::where('slug', $slug)->value('id')) ? PageResource::getUrl('edit', ['record' => $id]) : PageResource::getUrl();
        $tab = fn (string $screen, string $id) => fn () => $screen::getUrl(['tab' => $id]);

        return [
            [BookResource::class, 'Yeni kitap eklemek', 'Bilgilerini yazıp kaydedin, sonra “Kapak ve sayfalar”dan kapağını ve iç sayfalarını yükleyin.', fn () => BookResource::getUrl('create'), 'kitap ekle yükle'],
            [BookResource::class, 'Kapağı ya da ön izleme sayfalarını değiştirmek', 'Listede kitabın yanındaki üç noktadan “Kapak ve sayfalar”ı seçin.', null, 'kapak pdf iç sayfa sırt'],
            [BookResource::class, 'Kitabı siteden kaldırmak', 'Listede kitabın satırındaki düğmeyi kapatın. Kitap panelde kalır, açınca geri gelir.', null, 'gizle yayın sil kaldır'],
            [Prices::class, 'Fiyat değiştirmek ya da toplu zam yapmak', 'Kutuya yeni fiyatı yazıp dışına tıklayın. Çok kitap için soldaki kutucukları işaretleyin.', null, 'fiyat indirim ücret yüzde'],
            [Prices::class, 'Kitabı “Tükendi” ya da “Ön siparişte” yapmak', '“Durum” sütunundan seçin, kendiliğinden kaydedilir.', null, 'stok bitti satışta'],
            [SeriesResource::class, 'Yeni seri oluşturmak', '“Seri ekle” ile adını girin, sonra kitapların kendi sayfasından bu seriyi seçin.', null, 'seri ekle'],
            [BookSetResource::class, 'Kitapları set olarak satmak', 'Adını yazın, kitapları seçin, fiyatını ve Dükkan adresini girin, “Sitede yayınla”yı açın.', fn () => BookSetResource::getUrl('create'), 'set ekle paket'],
            [PersonResource::class, 'Yazarın fotoğrafını ya da biyografisini girmek', 'Kişinin yanındaki “Düzenle”ye basın.', null, 'yazar çizer resim'],

            [SceneEditor::class, 'Ana sayfanın büyük resmini değiştirmek', 'Çizimlere tıklayıp taşıyabilir, yazıyı değiştirebilirsiniz. Kaydetmeden site değişmez.', null, 'anasayfa sahne'],
            [HomeSectionResource::class, 'Ana sayfada bir bölümü gizlemek ya da yerini değiştirmek', 'Düğmesini kapatın ya da “Sırayı değiştir” ile sürükleyin.', null, 'anasayfa sıra'],
            [PostResource::class, 'Blog yazısı yazmak', '“Yayınla” kapalıyken taslak kalır, hazır olunca açın.', fn () => PostResource::getUrl('create'), 'blog ekle haber'],
            [PageResource::class, 'Hakkımızda sayfasını düzenlemek', 'Yazıları bölüm bölüm değiştirip kaydedin.', $page('hakkimizda'), 'hakkımızda tarihçe'],
            [PageResource::class, 'KVKK metnini düzenlemek', 'Köşeli ayraçlı yerlere dokunmayın, onlar “Site ve şirket bilgileri”nden dolar.', $page('kvkk'), 'kvkk aydınlatma gizlilik'],
            [ColouringResource::class, 'Boyama atölyesine resim eklemek', 'Adını yazıp çizgi resmini yükleyin. Çizgisi açık kalmış yer varsa program gösterir.', fn () => ColouringResource::getUrl('create'), 'boyama çizim yükle ekle'],

            [SubmissionResource::class, 'Gelen mesajı okuyup cevaplamak', 'Mesajı açın, “Cevapla”ya basın.', null, 'mesaj cevap başvuru'],
            [CommentResource::class, 'Okur yorumunu onaylamak', '“Onay bekleyen” sekmesinde yorumun yanındaki “Onayla”ya basın.', null, 'yorum onay reddet'],
            [NewsletterResource::class, 'Bülten göndermek', 'Bülteni hazırlayın, kendinize deneme gönderin, sonra “Üyelere gönder”e basın.', fn () => NewsletterResource::getUrl('create'), 'e-posta mail'],
            [SubscriberResource::class, 'Bülten üyelerini görmek ya da Excel’e almak', '“Üyeler” sekmesinde listelenir. Yeni kişi için “Üye davet et”e basın.', null, 'abone liste davet indir'],

            [VisitReportPage::class, 'Siteye kaç kişi girdiğini görmek', 'Üstten dönemi seçin; isterseniz Excel olarak indirin.', null, 'ziyaretçi istatistik excel'],
            [ClickReportPage::class, 'Hangi kitabın Satın Al’ına basıldığını görmek', 'Satış sayısı değil, Dükkan’a kaç kez gidildiğidir.', null, 'satış tıklama excel'],

            [ContactSettings::class, 'Telefonu, WhatsApp’ı, e-postayı ya da adresi değiştirmek', 'Bir kez yazmanız yeter, iletişim sayfası ve sitenin altı birlikte değişir.', $tab(ContactSettings::class, 'bilgiler'), 'telefon numara mail iletişim'],
            [ContactSettings::class, 'Tatil gününü ya da çalışma saatini girmek', '“Çalışma saatleri” bölümünden günü ya da kapalı günü ekleyin.', $tab(ContactSettings::class, 'bilgiler'), 'bayram kapalı mesai'],
            [FooterSettings::class, 'Sosyal medya hesabı eklemek', '“Hesap ekle”ye basın, yerini seçip bağlantısını yapıştırın.', null, 'instagram facebook youtube'],
            [SiteInfo::class, 'Logoyu ya da sloganı değiştirmek', '“Site” sekmesinden yeni logoyu seçin.', $tab(SiteInfo::class, 'site'), 'logo slogan site adı'],
            [SiteInfo::class, 'Şirket unvanını, MERSİS ve KEP’i girmek', '“Şirket” sekmesine yazın, KVKK metnine kendiliğinden yerleşir.', $tab(SiteInfo::class, 'sirket'), 'şirket unvan resmî'],
            [MenuItemResource::class, 'Sitenin menüsüne bağlantı eklemek', 'Üst menü, alt menü ya da en alt satır sekmesini seçip ekleyin.', null, 'menü link'],
            [ThemeSettings::class, 'Sitenin renklerini değiştirmek', 'Rengi seçip kaydedin, bütün sayfalar birlikte değişir.', null, 'renk yazı tipi'],
            [UiTextResource::class, 'Bir düğmenin yazısını değiştirmek', 'Yazıyı arayın, “Düzenle”ye basın. “Hazır yazıya dön” ile geri alabilirsiniz.', null, 'buton metin'],
            [Translations::class, 'İngilizce çeviriyi düzeltmek', 'Kontrol bekleyenler burada listelenir, “Aç” ile düzeltin.', null, 'ingilizce çeviri'],
            [FormResource::class, 'Mesaj gelince kime e-posta gideceğini seçmek', 'Formu açıp bildirim adresini yazın.', null, 'bildirim form'],

            [TrashPage::class, 'Sildiğim bir şeyi geri getirmek', 'Yanındaki “Geri yükle”ye basın. Silinenler '.Trash::DAYS.' gün burada bekler.', null, 'silinen kurtarmak geri al'],
            [UserResource::class, 'Yeni yönetici eklemek', '“Yönetici ekle”ye basıp adını ve e-postasını yazın.', null, 'kullanıcı hesap'],
            [ActivityLogResource::class, 'Kimin neyi değiştirdiğine bakmak', 'Kişiye, bölüme ya da tarihe göre süzebilirsiniz.', null, 'günlük kayıt'],
            [Security::class, 'Siteye saldırı olup olmadığına bakmak', 'Son 24 saatteki denemeler ve eksik önlemler listelenir.', null, 'saldırı hacker şüpheli koruma'],
            [EditProfile::class, 'Kendi adımı ya da şifremi değiştirmek', 'Sağ üstteki yuvarlak simgeden “Profil”e de girebilirsiniz.', fn () => filament()->getProfileUrl(), 'şifre parola ad profil hesabım'],
        ];
    }

    /** @return Collection<int, array{baslik: string, nasil: string, yer: string, grup: string, simge: mixed, url: string, ara: string}> Bu yöneticinin yapabildiği işler */
    public static function tasks(): Collection
    {
        return collect(self::jobs())->filter(fn (array $job) => self::allowed($job[0]))->map(function (array $job) {
            [$screen, $title, $how, $url, $words] = $job;
            $mine = $screen === EditProfile::class;

            return ['baslik' => $title, 'nasil' => $how, 'yer' => $mine ? 'Profil' : self::place($screen), 'grup' => $mine ? 'Yönetim' : self::group($screen),
                'simge' => $mine ? 'heroicon-o-user-circle' : $screen::getNavigationIcon(), 'url' => $url ? $url() : $screen::getUrl(), 'ara' => $words];
        })->values();
    }

    /** Aranan sözlere uyan işler, sonra ekranlar; en çok uyan önce @return Collection<int, array<string, mixed>> */
    public static function search(string $query, bool $screens = true): Collection
    {
        $words = array_diff(array_filter(explode(' ', SiteSearch::fold(mb_substr($query, 0, 100))), fn ($w) => strlen($w) > 1), ['nasil', 'nerede', 'nereden', 'nereye', 'yapilir', 'bir', 've', 'ya', 'da', 'de', 'ile', 'icin', 'ne', 'mi', 'istiyorum', 'yapmak']);
        if (! $words) {
            return collect();
        }
        $items = self::tasks();
        if ($screens) {
            $items = $items->concat(collect(self::screens())->filter(fn ($s, $screen) => self::allowed($screen))->map(fn (array $s, string $screen) => [
                'baslik' => self::label($screen), 'nasil' => (string) $s[0], 'yer' => self::place($screen), 'grup' => self::group($screen), 'simge' => $screen::getNavigationIcon(), 'url' => $screen::getUrl(), 'ara' => $s[2],
            ])->values());
        }

        $found = $items->map(function (array $item) use ($words) {
            [$title, $other] = [explode(' ', SiteSearch::fold($item['baslik'])), explode(' ', SiteSearch::fold($item['ara'].' '.$item['yer']))];
            $hits = collect($words)->map(fn ($w) => max(3 * self::matches($w, $title), 2 * self::matches($w, $other)));

            return $item + ['uyan' => $hits->filter()->count(), 'puan' => $hits->sum()];
        })->where('uyan', '>', 0);

        return $found->where('uyan', $found->max('uyan'))->sortByDesc('puan')->values();
    }

    /** Sözün başı tutuyorsa 2, ekli hâli tutuyorsa 1: "kap" → kapak, "telefonu" → telefon, "kitabı" → kitap @param list<string> $tokens */
    private static function matches(string $word, array $tokens): int
    {
        $best = 0;
        foreach ($tokens as $token) {
            if ($token === '') {
                continue;
            }
            if (str_starts_with($token, $word)) {
                return 2;
            }
            $soft = substr($token, 0, -1).strtr(substr($token, -1), ['p' => 'b', 't' => 'd', 'k' => 'g']);
            if (strlen($token) > 2 && (str_starts_with($word, $token) || str_starts_with($word, $soft))) {
                $best = 1;
            }
        }

        return $best;
    }

    /** Ekran başlığının altındaki bir cümle ve "Sitede gör" bağlantısı */
    public static function intro(): View|string
    {
        $page = Livewire::current();
        $screen = match (true) {
            $page instanceof ListRecords => $page::getResource(),
            $page !== null => $page::class,
            default => null,
        };
        [$text, $url] = self::screens()[$screen] ?? [null, null];
        $url = $url ? $url() : null;

        return $text || $url ? view('filament.ekran-aciklamasi', ['text' => $text, 'url' => $url]) : '';
    }

    /** Menüde ayrı satırı olmayan ekranlar: [hangi ekranın içinde, oradaki adı] */
    private const INSIDE = [
        PostCategoryResource::class => [PostResource::class, 'Kategoriler'],
        GenreResource::class => [AgeGroupResource::class, 'Türler'],
        SubscriberResource::class => [NewsletterResource::class, 'Üyeler'],
    ];

    public static function label(string $screen): string
    {
        return match ($screen) {
            PostCategoryResource::class => 'Blog kategorileri',
            GenreResource::class => 'Türler',
            default => $screen::getNavigationLabel(),
        };
    }

    private static function group(string $screen): string
    {
        return (string) (self::INSIDE[$screen][0] ?? $screen)::getNavigationGroup();
    }

    /** "Site ayarları → İletişim bilgileri" */
    private static function place(string $screen): string
    {
        [$parent, $tab] = self::INSIDE[$screen] ?? [$screen, null];

        return collect([self::group($screen), self::label($parent), $tab])->filter()->unique()->join(' → ');
    }

    private static function allowed(string $screen): bool
    {
        return $screen === EditProfile::class || $screen::canAccess();
    }
}
