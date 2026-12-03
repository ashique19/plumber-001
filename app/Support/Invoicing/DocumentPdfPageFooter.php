<?php

namespace App\Support\Invoicing;

use ArPHP\I18N\Arabic;
use Dompdf\Canvas;
use Dompdf\FontMetrics;

final class DocumentPdfPageFooter
{
    public static function endDocumentCallback(string $sellerEn = '', string $sellerAr = ''): callable
    {
        return static function (int $pageNumber, int $pageCount, Canvas $canvas, FontMetrics $fontMetrics) use ($sellerEn, $sellerAr): void {
            self::paint($pageNumber, $pageCount, $canvas, $fontMetrics, $sellerEn, $sellerAr);
        };
    }

    private static function paint(
        int $pageNumber,
        int $pageCount,
        Canvas $canvas,
        FontMetrics $fontMetrics,
        string $sellerEn = '',
        string $sellerAr = '',
    ): void {
        $font = $fontMetrics->getFont(DocumentPdfFonts::FAMILY_LATIN, 'normal');
        $size = 8.0;
        $color = [0.45, 0.45, 0.45];
        $marginX = 28.0;
        $width = $canvas->get_width();
        $y = $canvas->get_height() - 22;

        $canvas->line($marginX, $y - 6, $width - $marginX, $y - 6, [0.85, 0.87, 0.90], 0.5);

        $arabic = new Arabic;

        if ($sellerEn !== '') {
            $canvas->text($marginX, $y, $sellerEn, $font, $size, $color);
        }

        $pageWordAr = $arabic->utf8Glyphs('صفحة', 20, false, false);
        $en = 'Page '.$pageNumber.' / '.$pageCount;
        $sep = '  ·  ';
        $ar = $pageWordAr.' '.$pageNumber.' / '.$pageCount;

        $enWidth = $canvas->get_text_width($en, $font, $size);
        $sepWidth = $canvas->get_text_width($sep, $font, $size);
        $arWidth = $canvas->get_text_width($ar, $font, $size);
        $total = $enWidth + $sepWidth + $arWidth;
        $x = max($marginX, ($width - $total) / 2);

        $canvas->text($x, $y, $en, $font, $size, $color);
        $canvas->text($x + $enWidth, $y, $sep, $font, $size, $color);
        $canvas->text($x + $enWidth + $sepWidth, $y, $ar, $font, $size, $color);

        if ($sellerAr !== '') {
            $shapedAr = $arabic->utf8Glyphs($sellerAr, 120, false, false);
            $sellerArWidth = $canvas->get_text_width($shapedAr, $font, $size);
            $canvas->text(max($marginX, $width - $marginX - $sellerArWidth), $y, $shapedAr, $font, $size, $color);
        }
    }
}
