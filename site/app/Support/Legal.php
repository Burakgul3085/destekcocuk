<?php

namespace App\Support;

use App\Models\MenuItem;
use App\Models\Page;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** KVKK, gizlilik, çerez gibi yasal sayfaların görünümü ve ilk kurulumdaki taslak metinleri */
class Legal
{
    /** Sayfanın çizimi => [paneldeki adı, sayfanın rengi (tema ayarı), çizimin eni, boyu] */
    public const LOOKS = [
        'kalkan' => ['Kalkan (kişisel veriler)', 'sea', 415, 455],
        'kilit' => ['Kilit (gizlilik)', 'primary', 463, 461],
        'kurabiye' => ['Kurabiye (çerezler)', 'accent', 443, 426],
    ];

    /** Doldurulması gereken yer: [Şirket unvanı] */
    private const GAP = '~\[(?=[^\[\]<>]*\p{L})[^\[\]<>]{2,90}\]~u';

    /** İlk kurulumda açılan sayfalar: adres => [çizim, başlık, açıklama, "aydınlatma metni / çerez politikası sayfası" ayarı] */
    private const PAGES = [
        'kvkk' => ['kalkan', ['tr' => 'KVKK aydınlatma metni', 'en' => 'Personal data notice'], ['tr' => 'Destek Çocuk sitesinde hangi kişisel verilerin, neden ve ne kadar süreyle işlendiği, haklarınız ve başvuru yolları.', 'en' => 'Which personal data the Destek Çocuk website processes, why, for how long, and how to use your rights.'], 'contact.privacy'],
        'gizlilik-politikasi' => ['kilit', ['tr' => 'Gizlilik politikası', 'en' => 'Privacy policy'], ['tr' => 'Destek Çocuk sitesini gezerken bilgilerinizi nasıl koruduğumuzun sade anlatımı.', 'en' => 'A plain account of how we protect your information while you use the Destek Çocuk website.'], null],
        'cerez-politikasi' => ['kurabiye', ['tr' => 'Çerez politikası', 'en' => 'Cookie policy'], ['tr' => 'Destek Çocuk sitesinin tarayıcınızda ne sakladığı ve bunları nasıl yönetebileceğiniz.', 'en' => 'What the Destek Çocuk website stores in your browser and how you can manage it.'], 'stats.cookie_page'],
    ];

    /**
     * Metinlerdeki başlıklara bağlantı verilir, tablolar telefonda kart gibi dizilsin diye hücrelere sütun adı yazılır.
     *
     * @param  Collection<int, array<string, mixed>>  $blocks  Blocks::present() sonucu
     * @return array{0: Collection<int, array<string, mixed>>, 1: list<array{id: string, ad: string}>} [bölümler, içindekiler]
     */
    public static function prepare(Collection $blocks): array
    {
        $toc = [];
        $blocks = $blocks->map(function (array $block) use (&$toc) {
            if ($block['tur'] === 'metin') {
                $block['html'] = self::decorate($block['html'], $toc);
            }

            return $block;
        });

        return [$blocks, $toc];
    }

    /** @param list<array{id: string, ad: string}> $toc */
    private static function decorate(string $html, array &$toc): string
    {
        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="utf-8"?><div>'.$html.'</div>', LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET | LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        $path = new DOMXPath($dom);
        $text = fn (?\DOMNode $node) => trim((string) preg_replace('/[\s\x{00a0}]+/u', ' ', (string) $node?->textContent));

        foreach ($path->query('//h2') as $heading) {
            /** @var DOMElement $heading */
            if ('' === $name = $text($heading)) {
                continue;
            }
            $id = $base = 'b-'.(Str::limit(Str::slug($name), 60, '') ?: 'bolum');
            for ($n = 2; in_array($id, array_column($toc, 'id'), true); $n++) {
                $id = "{$base}-{$n}";
            }
            $heading->setAttribute('id', $id);
            $toc[] = ['id' => $id, 'ad' => $name];
        }

        foreach ($path->query('//table') as $table) {
            /** @var DOMElement $table */
            $rows = iterator_to_array($path->query('.//tr', $table));
            $cells = fn (DOMElement $row) => collect(iterator_to_array($row->childNodes))->filter(fn ($c) => $c instanceof DOMElement && in_array($c->tagName, ['td', 'th'], true))->values();
            $head = $rows ? $cells($rows[0]) : collect();
            // Yalnız ilk satırı baştan sona başlık olan, birleşik hücresi olmayan tablolar karta dönüşür; ötekiler yana kayar
            if (count($rows) < 2 || $head->isEmpty() || $head->contains(fn ($c) => $c->tagName !== 'th') || $path->query('.//*[@colspan>1 or @rowspan>1]', $table)->length) {
                continue;
            }
            $table->setAttribute('class', 'kartli');
            $rows[0]->setAttribute('class', 'tablobas');
            foreach (array_slice($rows, 1) as $row) {
                $cells($row)->each(fn (DOMElement $cell, int $i) => $cell->setAttribute('data-ad', $text($head[$i] ?? null)));
            }
        }

        $html = implode('', array_map(fn ($node) => $dom->saveHTML($node), iterator_to_array($path->query('/div')->item(0)?->childNodes ?? [])));

        // Yalnız etiketlerin dışındaki yazı işaretlenir
        return preg_replace_callback('~(<[^>]*>)|([^<]+)~u', fn ($m) => $m[1] !== '' ? $m[1] : preg_replace(self::GAP, '<mark>$0</mark>', $m[2]), $html) ?? $html;
    }

    /** @return list<string> "Kısaca" kutusunun maddeleri */
    public static function summary(Page $page): array
    {
        return collect(preg_split('/\R/u', $page->localized('summary')))->map(fn ($line) => trim(ltrim(trim($line), '-•*')))->filter()->take(8)->values()->all();
    }

    /** @return Collection<int, Page> Yayındaki yasal sayfalar */
    public static function pages(): Collection
    {
        return Page::published()->whereIn('legal', array_keys(self::LOOKS))->orderBy('id')->get(['id', 'title', 'slug', 'legal']);
    }

    /** @return array<string, int> Yayındaki yasal sayfalarda doldurulmamış yerler: başlık => kaç farklı yer (Türkçesinde) */
    public static function gaps(): array
    {
        return Page::published()->whereIn('legal', array_keys(self::LOOKS))->orderBy('id')->get()->mapWithKeys(function (Page $page) {
            preg_match_all(self::GAP, Blocks::plain($page->body, 'tr'), $m);

            return [$page->activityTitle() => count(array_unique($m[0]))];
        })->filter()->all();
    }

    /**
     * Eksik yasal sayfaları taslak metinleriyle açar; menüye ve ilgili ayarlara bağlar.
     * Var olan bir sayfanın yazısına, menüdeki bir bağlantıya ya da seçilmiş bir ayara dokunmaz.
     *
     * @return list<string> Yapılanlar
     */
    public static function install(): array
    {
        return DB::transaction(function () {
            $done = [];
            foreach (self::PAGES as $slug => [$look, $title, $description, $setting]) {
                $page = Page::withTrashed()->where('slug', $slug)->first();
                $sample = $page && ! $page->trashed() && str_starts_with(Blocks::plain($page->body, 'tr'), 'Örnek metin. Yayınevinin hukuk birimi');

                if (! $page || $sample) {
                    $page ??= new Page(['slug' => $slug, 'is_published' => true]);
                    $page->fill(['title' => $title, 'description' => $description, 'legal' => $look, 'summary' => self::draft($slug, 'ozet.txt'), 'body' => [['type' => 'metin', 'data' => ['metin' => self::draft($slug, 'html')]]]])->save();
                    $done[] = $title['tr'].($sample ? ' dolduruldu' : ' açıldı');
                }
                if ($page->trashed()) {
                    continue; // yönetici bilerek silmiş
                }
                if (! MenuItem::withTrashed()->where('target', "icerik:{$page->id}")->exists()) {
                    MenuItem::create(['place' => 'yasal', 'target' => "icerik:{$page->id}"]);
                    $done[] = $title['tr'].' en alt satıra eklendi';
                }
                if ($setting && ! Settings::get($setting)) {
                    Settings::save([$setting => $page->id], 'yasal sayfa ayarlarını');
                    $done[] = $title['tr'].' ayarlarda seçildi';
                }
            }

            return $done;
        });
    }

    /** @return array{tr: string, en: string} */
    private static function draft(string $slug, string $ending): array
    {
        return array_map(fn ($code) => trim((string) file_get_contents(database_path("yasal/{$slug}.{$code}.{$ending}"))), ['tr' => 'tr', 'en' => 'en']);
    }
}
