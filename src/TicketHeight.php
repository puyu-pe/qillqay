<?php

namespace PuyuPe\Qillqay;

use mikehaertl\wkhtmlto\Pdf;
use RuntimeException;

/**
 * Measure printed coordinates, not DOM pixels: WebKit smart shrinking changes
 * the pixel-to-paper ratio. The probe and final PDF keep the same print options.
 */
final class TicketHeight
{
    // Stay below the traditional PDF 14,400-point page dimension.
    private const MAX_HEIGHT_MM = 5000;

    public static function measure($html, array $options)
    {
        $marker = 'https://qillqay.invalid/ticket-height/' . bin2hex(random_bytes(16));
        $probeOptions = $options;
        $probeOptions['page-height'] = self::MAX_HEIGHT_MM . 'mm';
        $probe = new Pdf($probeOptions);
        // The link is only present in the disposable probe. Its annotation gives
        // us the bottom position in actual PDF points after layout and scaling.
        $anchor = '<a href="' . $marker . '" style="display:block!important;'
            . 'clear:both!important;font-size:1px!important;line-height:1px!important;'
            . 'height:1px!important;margin:0!important;padding:0!important">.</a>';
        $probe->addPage($html . $anchor);
        $content = $probe->toString();
        if ($content === false) {
            throw new RuntimeException('Could not measure ticket: ' . $probe->getError());
        }
        self::assertSinglePage($content);

        // wkhtmltopdf 0.12.6 writes uncompressed page/annotation dictionaries.
        // Match only this random marker's annotation, never arbitrary links.
        $number = '[-+]?\d+(?:\.\d+)?';
        $rectangle = "($number)\\s+($number)\\s+($number)\\s+($number)";
        $annotation = '~<<\s*/Type\s*/Annot\s*/Subtype\s*/Link\s*/Rect\s*\[\s*'
            . $rectangle . '\s*\](?:(?!endobj).)*?/URI\s*\(' . preg_quote($marker, '~') . '\)~s';
        if (!preg_match($annotation, $content, $link)
            || !preg_match('~/MediaBox\s*\[\s*0\s+0\s+[\d.]+\s+([\d.]+)\s*\]~', $content, $page)) {
            throw new RuntimeException('Could not read ticket height from the renderer PDF.');
        }
        $pageHeight = (float) $page[1];
        $bottom = min((float) $link[2], (float) $link[4]);
        if ($bottom < 0 || $bottom >= $pageHeight) {
            throw new RuntimeException('Invalid ticket height measurement.');
        }
        // The printed coordinate already includes the top margin. Restore the
        // bottom margin and allow 2 mm for point rounding and trailing spacing.
        $height = ceil(($pageHeight - $bottom) * 25.4 / 72 + 5 + 2);
        if ($height >= self::MAX_HEIGHT_MM) {
            throw new RuntimeException('Ticket exceeds the supported 5000 mm page height.');
        }
        return $height;
    }

    public static function assertSinglePage($content)
    {
        if (strpos($content, '%PDF-') !== 0
            || preg_match_all('~/Type\s*/Page\b~', $content) !== 1) {
            throw new RuntimeException('Ticket must fit on one page; check its size and page-break styles.');
        }
    }
}
