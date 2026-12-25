<?php

namespace App\Support\Excel;

use DateTimeImmutable;
use DateTimeInterface;

/** Excel sayfası: hücreler, birleştirmeler, grafikler. Satır ve sütunlar 1'den başlar. */
class Sheet
{
    /** @var array<int, array<int, array{0: mixed, 1: int}>> */
    private array $cells = [];

    /** @var array<int, float> */
    private array $heights = [];

    /** @var list<string> */
    private array $merges = [];

    /** @var list<string> */
    private array $rules = [];

    /** @var list<array<string, mixed>> */
    public array $charts = [];

    private ?string $filter = null;

    private int $frozen = 0;

    public ?int $repeat = null;

    /** @param list<float> $widths A'dan başlayarak sütun genişlikleri */
    public function __construct(private readonly Workbook $book, public readonly string $name, private readonly array $widths, private readonly string $tab, private readonly bool $landscape, private readonly bool $onePage = false) {}

    /** @param mixed $value yazı, sayı, tarih, ["f" => formül, "v" => sonucu] ya da boş @param array<string, mixed> $style */
    public function put(int $row, int $column, mixed $value, array $style = []): static
    {
        if ($value instanceof DateTimeInterface) {
            $style += ['num' => 'dd.mm.yyyy'];
        }
        $this->cells[$row][$column] = [$value, $this->book->style($style)];

        return $this;
    }

    /** @param list<mixed> $values @param array<string, mixed>|list<array<string, mixed>> $style tek biçim ya da sütun sütun */
    public function row(int $row, int $column, array $values, array $style = [], ?float $height = null): static
    {
        foreach ($values as $i => $value) {
            $this->put($row, $column + $i, $value, array_is_list($style) ? ($style[$i] ?? []) : $style);
        }

        return $height ? $this->height($row, $height) : $this;
    }

    /** Birleşik alan; biçim bütün hücrelere verilir ki kenarlık ve zemin eksik kalmasın @param array<string, mixed> $style */
    public function area(int $row, int $column, int $rows, int $columns, mixed $value, array $style = []): static
    {
        for ($r = $row; $r < $row + $rows; $r++) {
            for ($c = $column; $c < $column + $columns; $c++) {
                $this->put($r, $c, $r === $row && $c === $column ? $value : null, $style);
            }
        }
        if ($rows * $columns > 1) {
            $this->merges[] = self::range($row, $column, $row + $rows - 1, $column + $columns - 1);
        }

        return $this;
    }

    public function height(int $row, float $points): static
    {
        $this->heights[$row] = $points;

        return $this;
    }

    /** Başlık satırı ekranda sabit kalır, çıktıda her sayfada yinelenir, süzgeç okları çıkar */
    public function head(int $row, int $firstColumn, int $lastColumn, int $lastRow, bool $filter = true): static
    {
        $this->frozen = $this->repeat = $row;
        $this->filter = $filter && $lastRow > $row ? self::range($row, $firstColumn, $lastRow, $lastColumn) : null;

        return $this;
    }

    /** Hücrenin içinde, sayının büyüklüğü kadar dolan çubuk */
    public function bars(string $range, string $color): static
    {
        $this->rules[] = "<conditionalFormatting sqref=\"{$range}\"><cfRule type=\"dataBar\" priority=\"%d\"><dataBar minLength=\"0\" maxLength=\"85\"><cfvo type=\"num\" val=\"0\"/><cfvo type=\"max\"/><color rgb=\"FF{$color}\"/></dataBar></cfRule></conditionalFormatting>";

        return $this;
    }

    public function heat(string $range, string $low, string $high): static
    {
        $this->rules[] = "<conditionalFormatting sqref=\"{$range}\"><cfRule type=\"colorScale\" priority=\"%d\"><colorScale><cfvo type=\"num\" val=\"0\"/><cfvo type=\"max\"/><color rgb=\"FF{$low}\"/><color rgb=\"FF{$high}\"/></colorScale></cfRule></conditionalFormatting>";

        return $this;
    }

    /** @param array<string, mixed> $chart Chart sınıfına bakın @param array{0: int, 1: int, 2: int, 3: int} $place ilk satır, ilk sütun, son satır, son sütun (son hücre dışarıda) */
    public function chart(array $chart, array $place): static
    {
        $this->charts[] = $chart + ['yer' => $place];

        return $this;
    }

    /** Grafiklerin veriyi okuduğu yer: 'Günler'!$B$6:$B$35 */
    public function ref(int $row, int $column, int $lastRow, ?int $lastColumn = null): string
    {
        return "'".str_replace("'", "''", $this->name)."'!$".self::letter($column).'$'.$row.':$'.self::letter($lastColumn ?? $column).'$'.$lastRow;
    }

    public static function letter(int $column): string
    {
        $out = '';
        for (; $column > 0; $column = intdiv($column - 1, 26)) {
            $out = chr(65 + ($column - 1) % 26).$out;
        }

        return $out;
    }

    public static function range(int $row, int $column, int $lastRow, int $lastColumn): string
    {
        return self::letter($column).$row.':'.self::letter($lastColumn).$lastRow;
    }

    public function xml(bool $first): string
    {
        $rows = array_unique([...array_keys($this->cells), ...array_keys($this->heights)]);
        sort($rows);
        $out = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n".'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            ."<sheetPr><tabColor rgb=\"FF{$this->tab}\"/><pageSetUpPr fitToPage=\"1\"/></sheetPr>"
            .'<sheetViews><sheetView showGridLines="0" workbookViewId="0"'.($first ? ' tabSelected="1"' : '').'>'
            .($this->frozen ? '<pane ySplit="'.$this->frozen.'" topLeftCell="A'.($this->frozen + 1).'" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft" activeCell="A'.($this->frozen + 1).'" sqref="A'.($this->frozen + 1).'"/>' : '<selection activeCell="A1" sqref="A1"/>')
            .'</sheetView></sheetViews><sheetFormatPr defaultRowHeight="18" customHeight="1"/><cols>';
        foreach ($this->widths as $i => $width) {
            $out .= '<col min="'.($i + 1).'" max="'.($i + 1)."\" width=\"{$width}\" customWidth=\"1\"/>";
        }
        $out .= '</cols><sheetData>';
        foreach ($rows as $row) {
            $out .= "<row r=\"{$row}\"".(isset($this->heights[$row]) ? " ht=\"{$this->heights[$row]}\" customHeight=\"1\"" : '').'>';
            $cells = $this->cells[$row] ?? [];
            ksort($cells);
            foreach ($cells as $column => [$value, $style]) {
                $out .= $this->cell(self::letter($column).$row, $value, $style);
            }
            $out .= '</row>';
        }
        $out .= '</sheetData>'.($this->filter ? "<autoFilter ref=\"{$this->filter}\"/>" : '');
        if ($this->merges) {
            $out .= '<mergeCells count="'.count($this->merges).'">'.implode('', array_map(fn ($m) => "<mergeCell ref=\"{$m}\"/>", $this->merges)).'</mergeCells>';
        }
        foreach ($this->rules as $i => $rule) {
            $out .= sprintf($rule, $i + 1);
        }

        return $out.'<printOptions horizontalCentered="1"/><pageMargins left="0.4" right="0.4" top="0.5" bottom="0.6" header="0.3" footer="0.3"/>'
            .'<pageSetup paperSize="9" orientation="'.($this->landscape ? 'landscape' : 'portrait').'" fitToWidth="1" fitToHeight="'.($this->onePage ? 1 : 0).'"/><headerFooter><oddFooter>&amp;L&amp;9'.Workbook::text(str_replace('&', '&&', $this->name)).'&amp;R&amp;9Sayfa &amp;P / &amp;N</oddFooter></headerFooter>'
            .($this->charts ? '<drawing r:id="rId1"/>' : '').'</worksheet>';
    }

    private function cell(string $at, mixed $value, int $style): string
    {
        $open = "<c r=\"{$at}\" s=\"{$style}\"";

        return match (true) {
            $value === null, $value === '' => "{$open}/>",
            is_array($value) => "{$open}><f>".Workbook::text($value['f']).'</f><v>'.$this->number($value['v']).'</v></c>',
            is_int($value), is_float($value) => "{$open}><v>".$this->number($value).'</v></c>',
            $value instanceof DateTimeInterface => "{$open}><v>".$this->number(self::serial($value)).'</v></c>',
            default => "{$open} t=\"s\"><v>".$this->book->string((string) $value).'</v></c>',
        };
    }

    private function number(int|float $value): string
    {
        return is_int($value) ? (string) $value : rtrim(rtrim(number_format($value, 10, '.', ''), '0'), '.');
    }

    /** Excel günleri 30 Aralık 1899'dan sayar; saat, günün kesridir */
    public static function serial(DateTimeInterface $date): float
    {
        return (int) (new DateTimeImmutable('1899-12-30'))->diff(new DateTimeImmutable($date->format('Y-m-d')))->days + ((int) $date->format('G') * 3600 + (int) $date->format('i') * 60 + (int) $date->format('s')) / 86400;
    }
}
