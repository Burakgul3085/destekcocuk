<?php

namespace App\Support\Excel;

/**
 * Gerçek Excel grafiği (resim değil; hücreler değişince kendisi de değişir).
 * ["tur" => cizgi|sutun|cubuk|halka, "baslik" => yazı, "adlar" => [hücre aralığı, liste, sayı ya da tarihse biçimi], "seriler" => [["ad", "yer" => hücre aralığı, "sayilar" => liste, "renk"]], "renkler" => halka dilimleri]
 */
class Chart
{
    private const SOFT = '55606F';

    /** @param array<string, mixed> $c */
    public static function xml(array $c): string
    {
        $series = '';
        foreach ($c['seriler'] as $i => $s) {
            $series .= self::series($c, $s, $i);
        }
        $axes = '<c:axId val="111111"/><c:axId val="222222"/>';
        $plot = match ($c['tur']) {
            'cizgi' => "<c:lineChart><c:grouping val=\"standard\"/><c:varyColors val=\"0\"/>{$series}<c:marker val=\"1\"/>{$axes}</c:lineChart>",
            'halka' => "<c:doughnutChart><c:varyColors val=\"1\"/>{$series}<c:firstSliceAng val=\"0\"/><c:holeSize val=\"62\"/></c:doughnutChart>",
            default => '<c:barChart><c:barDir val="'.($c['tur'] === 'cubuk' ? 'bar' : 'col')."\"/><c:grouping val=\"clustered\"/><c:varyColors val=\"0\"/>{$series}<c:gapWidth val=\"55\"/>{$axes}</c:barChart>",
        };
        $legend = $c['tur'] === 'halka' || count($c['seriler']) > 1 ? '<c:legend><c:legendPos val="'.($c['tur'] === 'halka' ? 'b' : 't').'"/><c:overlay val="0"/>'.self::font(10).'</c:legend>' : '';

        return '<c:chartSpace xmlns:c="http://schemas.openxmlformats.org/drawingml/2006/chart" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><c:date1904 val="0"/><c:roundedCorners val="0"/><c:chart>'
            .'<c:title><c:tx><c:rich><a:bodyPr/><a:p><a:pPr><a:defRPr sz="1300" b="1"/></a:pPr><a:r><a:rPr lang="tr-TR" sz="1300" b="1"><a:solidFill><a:srgbClr val="'.Workbook::INK.'"/></a:solidFill></a:rPr><a:t>'.Workbook::text($c['baslik']).'</a:t></a:r></a:p></c:rich></c:tx><c:overlay val="0"/></c:title><c:autoTitleDeleted val="0"/>'
            ."<c:plotArea><c:layout/>{$plot}".($c['tur'] === 'halka' ? '' : self::axes($c)).'<c:spPr><a:noFill/></c:spPr></c:plotArea>'
            ."{$legend}<c:plotVisOnly val=\"1\"/><c:dispBlanksAs val=\"gap\"/></c:chart><c:spPr><a:solidFill><a:srgbClr val=\"FFFFFF\"/></a:solidFill><a:ln w=\"9525\"><a:solidFill><a:srgbClr val=\"D9E0E6\"/></a:solidFill></a:ln></c:spPr>".self::font(10).'</c:chartSpace>';
    }

    /** Grafiğin sayfadaki yeri @param array<string, mixed> $c */
    public static function frame(array $c, int $id): string
    {
        [$row, $column, $lastRow, $lastColumn] = $c['yer'];
        $at = fn (int $r, int $col) => '<xdr:col>'.($col - 1).'</xdr:col><xdr:colOff>0</xdr:colOff><xdr:row>'.($r - 1).'</xdr:row><xdr:rowOff>0</xdr:rowOff>';

        return "<xdr:twoCellAnchor><xdr:from>{$at($row, $column)}</xdr:from><xdr:to>{$at($lastRow, $lastColumn)}</xdr:to><xdr:graphicFrame macro=\"\"><xdr:nvGraphicFramePr><xdr:cNvPr id=\"".($id + 1)."\" name=\"Grafik {$id}\" descr=\"".Workbook::text($c['baslik']).'"/><xdr:cNvGraphicFramePr/></xdr:nvGraphicFramePr><xdr:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/></xdr:xfrm><a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/chart"><c:chart xmlns:c="http://schemas.openxmlformats.org/drawingml/2006/chart" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" r:id="rId'.$id.'"/></a:graphicData></a:graphic></xdr:graphicFrame><xdr:clientData/></xdr:twoCellAnchor>';
    }

    private static function series(array $c, array $s, int $i): string
    {
        [$where, $names, $format] = $c['adlar'] + [2 => null];
        $points = fn (array $values) => '<c:ptCount val="'.count($values).'"/>'.implode('', array_map(fn ($v, $n) => "<c:pt idx=\"{$n}\"><c:v>".Workbook::text((string) $v).'</c:v></c:pt>', $values, array_keys($values)));
        $fill = "<a:solidFill><a:srgbClr val=\"{$s['renk']}\"/></a:solidFill>";
        $line = '<c:spPr><a:ln w="28575" cap="rnd">'.$fill.'<a:round/></a:ln></c:spPr><c:marker><c:symbol val="none"/></c:marker>';
        $slices = '';
        foreach ($c['renkler'] ?? [] as $n => $color) {
            $slices .= "<c:dPt><c:idx val=\"{$n}\"/><c:bubble3D val=\"0\"/><c:spPr><a:solidFill><a:srgbClr val=\"{$color}\"/></a:solidFill><a:ln w=\"19050\"><a:solidFill><a:srgbClr val=\"FFFFFF\"/></a:solidFill></a:ln></c:spPr></c:dPt>";
        }
        $labels = fn (string $format, bool $percent, string $place, string $color) => "<c:dLbls><c:numFmt formatCode=\"{$format}\" sourceLinked=\"0\"/><c:spPr><a:noFill/><a:ln><a:noFill/></a:ln></c:spPr>".self::font(10, $color, true).$place.'<c:showLegendKey val="0"/><c:showVal val="'.($percent ? 0 : 1).'"/><c:showCatName val="0"/><c:showSerName val="0"/><c:showPercent val="'.($percent ? 1 : 0).'"/><c:showBubbleSize val="0"/></c:dLbls>';

        return "<c:ser><c:idx val=\"{$i}\"/><c:order val=\"{$i}\"/><c:tx><c:v>".Workbook::text($s['ad']).'</c:v></c:tx>'
            .match ($c['tur']) {
                'cizgi' => $line,
                // Çok ince dilimlerin yüzdeleri üst üste bineceği için yazılmaz; sayılar tabloda durur
                'halka' => $slices.$labels('[&lt;0.03]&quot;&quot;;0%', true, '', 'FFFFFF'),
                default => "<c:spPr>{$fill}</c:spPr><c:invertIfNegative val=\"0\"/>".$labels($c['bicim'] ?? '#,##0', false, '<c:dLblPos val="outEnd"/>', Workbook::INK),
            }
        .'<c:cat>'.($format ? '<c:numRef><c:f>'.Workbook::text($where).'</c:f><c:numCache><c:formatCode>'.Workbook::text($format)."</c:formatCode>{$points($names)}</c:numCache></c:numRef>" : '<c:strRef><c:f>'.Workbook::text($where)."</c:f><c:strCache>{$points($names)}</c:strCache></c:strRef>").'</c:cat>'
        .'<c:val><c:numRef><c:f>'.Workbook::text($s['yer'])."</c:f><c:numCache><c:formatCode>General</c:formatCode>{$points($s['sayilar'])}</c:numCache></c:numRef></c:val>"
        .($c['tur'] === 'cizgi' ? '<c:smooth val="0"/>' : '').'</c:ser>';
    }

    private static function axes(array $c): string
    {
        $bar = $c['tur'] === 'cubuk';
        $most = max(1, ...array_merge(...array_map(fn ($s) => array_values($s['sayilar']), $c['seriler'])));
        // Az sayıda tıklamada Excel 0,5 gibi ara çizgiler koymasın
        $unit = $most <= 5 ? '<c:majorUnit val="1"/>' : '';
        // Uzun aralıkta tarihler üst üste binmesin
        $skip = $bar ? 1 : (int) ceil(count($c['seriler'][0]['sayilar']) / 24);
        $none = '<c:spPr><a:ln><a:noFill/></a:ln></c:spPr>';

        return '<c:catAx><c:axId val="111111"/><c:scaling><c:orientation val="'.($bar ? 'maxMin' : 'minMax').'"/></c:scaling><c:delete val="0"/><c:axPos val="'.($bar ? 'l' : 'b').'"/><c:numFmt formatCode="'.Workbook::text($c['adlar'][2] ?? 'General').'" sourceLinked="0"/><c:majorTickMark val="none"/><c:minorTickMark val="none"/><c:tickLblPos val="low"/>'
            .'<c:spPr><a:ln w="9525"><a:solidFill><a:srgbClr val="C3CCD5"/></a:solidFill></a:ln></c:spPr>'.self::font(9).'<c:crossAx val="222222"/><c:crosses val="autoZero"/><c:auto val="0"/><c:lblAlgn val="ctr"/><c:lblOffset val="100"/>'.($skip > 1 ? "<c:tickLblSkip val=\"{$skip}\"/>" : '').'<c:noMultiLvlLbl val="1"/></c:catAx>'
            .'<c:valAx><c:axId val="222222"/><c:scaling><c:orientation val="minMax"/><c:min val="0"/></c:scaling><c:delete val="'.($c['tur'] === 'cizgi' ? 0 : 1).'"/><c:axPos val="'.($bar ? 't' : 'l').'"/>'
            .($c['tur'] === 'cizgi' ? '<c:majorGridlines><c:spPr><a:ln w="6350"><a:solidFill><a:srgbClr val="E3E8ED"/></a:solidFill></a:ln></c:spPr></c:majorGridlines>' : '')
            ."<c:numFmt formatCode=\"#,##0\" sourceLinked=\"0\"/><c:majorTickMark val=\"none\"/><c:minorTickMark val=\"none\"/><c:tickLblPos val=\"nextTo\"/>{$none}".self::font(9)."<c:crossAx val=\"111111\"/><c:crosses val=\"autoZero\"/><c:crossBetween val=\"between\"/>{$unit}</c:valAx>";
    }

    private static function font(int $size, string $color = self::SOFT, bool $bold = false): string
    {
        return '<c:txPr><a:bodyPr/><a:lstStyle/><a:p><a:pPr><a:defRPr sz="'.($size * 100).'" b="'.($bold ? 1 : 0)."\"><a:solidFill><a:srgbClr val=\"{$color}\"/></a:solidFill><a:latin typeface=\"Calibri\"/></a:defRPr></a:pPr><a:endParaRPr lang=\"tr-TR\"/></a:p></c:txPr>";
    }
}
