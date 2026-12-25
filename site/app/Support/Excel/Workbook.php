<?php

namespace App\Support\Excel;

use RuntimeException;
use ZipArchive;

/**
 * Tasarlanmış Excel (.xlsx) dosyası yazar: renk, birleşik hücre, süzgeç, hücre içi çubuk ve gerçek Excel grafikleri.
 * Yazılar hep yazı olarak girer; "=" ile başlayan bir ad formül gibi çalışamaz.
 */
class Workbook
{
    public const INK = '1B2433';

    /** @var list<Sheet> */
    private array $sheets = [];

    /** @var array<string, int> */
    private array $strings = [];

    private int $uses = 0;

    /** @var array<string, int> */
    private array $styles = [];

    /** @var array<string, int> */
    private array $fonts = [];

    /** @var array<string, int> */
    private array $fills = ['<fill><patternFill patternType="none"/></fill>' => 0, '<fill><patternFill patternType="gray125"/></fill>' => 1];

    /** @var array<string, int> */
    private array $borders = ['<border><left/><right/><top/><bottom/><diagonal/></border>' => 0];

    /** @var array<string, int> */
    private array $formats = [];

    public function __construct(private readonly string $title, private readonly string $author)
    {
        $this->style([]);
    }

    /** @param list<float> $widths */
    public function sheet(string $name, array $widths, string $tab = '1A7FA3', bool $landscape = true, bool $onePage = false): Sheet
    {
        return $this->sheets[] = new Sheet($this, mb_substr(preg_replace('~[\[\]:*?/\\\\]~u', ' ', $name), 0, 31), $widths, $tab, $landscape, $onePage);
    }

    /** @param array{b?: bool, i?: bool, size?: int, color?: string, bg?: string, al?: string, val?: string, wrap?: bool, indent?: int, num?: string, line?: string, gap?: string} $s line: alt çizgi rengi, gap: iki yanda boşluk gibi duran çizgi rengi */
    public function style(array $s): int
    {
        ksort($s);

        return $this->styles[json_encode($s)] ??= $this->build($s);
    }

    /** @var list<string> */
    private array $xfs = [];

    private function build(array $s): int
    {
        $font = '<font>'.(! empty($s['b']) ? '<b/>' : '').(! empty($s['i']) ? '<i/>' : '').'<sz val="'.($s['size'] ?? 11).'"/><color rgb="FF'.($s['color'] ?? self::INK).'"/><name val="Calibri"/><family val="2"/></font>';
        $fill = isset($s['bg']) ? "<fill><patternFill patternType=\"solid\"><fgColor rgb=\"FF{$s['bg']}\"/><bgColor indexed=\"64\"/></patternFill></fill>" : array_key_first($this->fills);
        $side = fn (string $name, ?string $color, string $kind) => $color ? "<{$name} style=\"{$kind}\"><color rgb=\"FF{$color}\"/></{$name}>" : "<{$name}/>";
        $border = '<border>'.$side('left', $s['gap'] ?? null, 'thick').$side('right', $s['gap'] ?? null, 'thick').'<top/>'.$side('bottom', $s['line'] ?? null, 'thin').'<diagonal/></border>';
        $format = isset($s['num']) ? $this->formats[$s['num']] ??= 164 + count($this->formats) : 0;
        $align = '<alignment vertical="'.($s['val'] ?? 'center').'"'.(isset($s['al']) ? " horizontal=\"{$s['al']}\"" : '').(! empty($s['wrap']) ? ' wrapText="1"' : '').(isset($s['indent']) ? " indent=\"{$s['indent']}\"" : '').'/>';
        $fontId = $this->fonts[$font] ??= count($this->fonts);
        $fillId = $this->fills[$fill] ??= count($this->fills);
        $borderId = $this->borders[$border] ??= count($this->borders);
        $this->xfs[] = "<xf numFmtId=\"{$format}\" fontId=\"{$fontId}\" fillId=\"{$fillId}\" borderId=\"{$borderId}\" xfId=\"0\" applyNumberFormat=\"1\" applyFont=\"1\" applyFill=\"1\" applyBorder=\"1\" applyAlignment=\"1\">{$align}</xf>";

        return count($this->xfs) - 1;
    }

    public function string(string $value): int
    {
        $this->uses++;

        return $this->strings[mb_substr($value, 0, 32000)] ??= count($this->strings);
    }

    /** XML'e girecek yazı: işaretler zararsız hâle gelir, dosyayı bozacak görünmez karakterler atılır */
    public static function text(string $value): string
    {
        return htmlspecialchars((string) preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', mb_scrub($value)), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    public function save(string $path): void
    {
        $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n";
        $office = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $package = 'http://schemas.openxmlformats.org/package/2006/relationships';
        $types = 'application/vnd.openxmlformats-officedocument.spreadsheetml';
        $files = $override = [];
        $links = $names = $list = '';
        $charts = 0;
        $drawings = 0;

        foreach ($this->sheets as $i => $sheet) {
            $n = $i + 1;
            $files["xl/worksheets/sheet{$n}.xml"] = $sheet->xml($i === 0);
            $override["/xl/worksheets/sheet{$n}.xml"] = "{$types}.worksheet+xml";
            $list .= '<sheet name="'.self::text($sheet->name)."\" sheetId=\"{$n}\" r:id=\"rId{$n}\"/>";
            $links .= "<Relationship Id=\"rId{$n}\" Type=\"{$office}/worksheet\" Target=\"worksheets/sheet{$n}.xml\"/>";
            if ($sheet->repeat) {
                $names .= "<definedName name=\"_xlnm.Print_Titles\" localSheetId=\"{$i}\">".self::text("'".str_replace("'", "''", $sheet->name)."'!\${$sheet->repeat}:\${$sheet->repeat}").'</definedName>';
            }
            if ($sheet->charts) {
                $drawings++;
                $frames = $rels = '';
                foreach ($sheet->charts as $c => $chart) {
                    $charts++;
                    $files["xl/charts/chart{$charts}.xml"] = $head.Chart::xml($chart);
                    $override["/xl/charts/chart{$charts}.xml"] = 'application/vnd.openxmlformats-officedocument.drawingml.chart+xml';
                    $rels .= '<Relationship Id="rId'.($c + 1)."\" Type=\"{$office}/chart\" Target=\"../charts/chart{$charts}.xml\"/>";
                    $frames .= Chart::frame($chart, $c + 1);
                }
                $files["xl/drawings/drawing{$drawings}.xml"] = $head."<xdr:wsDr xmlns:xdr=\"http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing\" xmlns:a=\"http://schemas.openxmlformats.org/drawingml/2006/main\">{$frames}</xdr:wsDr>";
                $files["xl/drawings/_rels/drawing{$drawings}.xml.rels"] = $head."<Relationships xmlns=\"{$package}\">{$rels}</Relationships>";
                $files["xl/worksheets/_rels/sheet{$n}.xml.rels"] = $head."<Relationships xmlns=\"{$package}\"><Relationship Id=\"rId1\" Type=\"{$office}/drawing\" Target=\"../drawings/drawing{$drawings}.xml\"/></Relationships>";
                $override["/xl/drawings/drawing{$drawings}.xml"] = 'application/vnd.openxmlformats-officedocument.drawing+xml';
            }
        }

        $last = count($this->sheets);
        $links .= '<Relationship Id="rId'.($last + 1)."\" Type=\"{$office}/styles\" Target=\"styles.xml\"/><Relationship Id=\"rId".($last + 2)."\" Type=\"{$office}/sharedStrings\" Target=\"sharedStrings.xml\"/>";
        $main = 'xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"';
        $files['xl/workbook.xml'] = $head."<workbook {$main} xmlns:r=\"{$office}\"><bookViews><workbookView xWindow=\"0\" yWindow=\"0\" windowWidth=\"28800\" windowHeight=\"16000\" tabRatio=\"800\"/></bookViews><sheets>{$list}</sheets>".($names ? "<definedNames>{$names}</definedNames>" : '').'</workbook>';
        $files['xl/_rels/workbook.xml.rels'] = $head."<Relationships xmlns=\"{$package}\">{$links}</Relationships>";
        $files['xl/styles.xml'] = $head.$this->stylesXml($main);
        $files['xl/sharedStrings.xml'] = $head."<sst {$main} count=\"{$this->uses}\" uniqueCount=\"".count($this->strings).'">'.implode('', array_map(fn ($s) => '<si><t xml:space="preserve">'.self::text((string) $s).'</t></si>', array_keys($this->strings))).'</sst>';
        $now = gmdate('Y-m-d\TH:i:s\Z');
        $files['docProps/core.xml'] = $head.'<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"><dc:title>'.self::text($this->title).'</dc:title><dc:creator>'.self::text($this->author)."</dc:creator><dcterms:created xsi:type=\"dcterms:W3CDTF\">{$now}</dcterms:created></cp:coreProperties>";
        $files['_rels/.rels'] = $head."<Relationships xmlns=\"{$package}\"><Relationship Id=\"rId1\" Type=\"{$office}/officeDocument\" Target=\"xl/workbook.xml\"/><Relationship Id=\"rId2\" Type=\"http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties\" Target=\"docProps/core.xml\"/></Relationships>";
        $override += ['/xl/workbook.xml' => "{$types}.sheet.main+xml", '/xl/styles.xml' => "{$types}.styles+xml", '/xl/sharedStrings.xml' => "{$types}.sharedStrings+xml", '/docProps/core.xml' => 'application/vnd.openxmlformats-package.core-properties+xml'];
        $parts = '';
        foreach ($override as $name => $type) {
            $parts .= "<Override PartName=\"{$name}\" ContentType=\"{$type}\"/>";
        }

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Excel dosyası yazılamadı.');
        }
        $zip->addFromString('[Content_Types].xml', $head."<Types xmlns=\"http://schemas.openxmlformats.org/package/2006/content-types\"><Default Extension=\"rels\" ContentType=\"application/vnd.openxmlformats-package.relationships+xml\"/><Default Extension=\"xml\" ContentType=\"application/xml\"/>{$parts}</Types>");
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }
        if (! $zip->close()) {
            throw new RuntimeException('Excel dosyası yazılamadı.');
        }
    }

    private function stylesXml(string $main): string
    {
        $formats = '';
        foreach ($this->formats as $code => $id) {
            $formats .= "<numFmt numFmtId=\"{$id}\" formatCode=\"".self::text($code).'"/>';
        }
        $all = fn (string $tag, array $items) => "<{$tag} count=\"".count($items).'">'.implode('', $items)."</{$tag}>";

        return "<styleSheet {$main}>".($formats ? '<numFmts count="'.count($this->formats)."\">{$formats}</numFmts>" : '')
            .$all('fonts', array_keys($this->fonts)).$all('fills', array_keys($this->fills)).$all('borders', array_keys($this->borders))
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'.$all('cellXfs', $this->xfs)
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }
}
