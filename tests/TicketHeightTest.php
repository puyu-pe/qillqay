<?php

namespace PuyuPe\Qillqay\Tests;

use PHPUnit\Framework\TestCase;
use PuyuPe\Qillqay\Generate;

class TicketHeightTest extends TestCase
{
    private function document()
    {
        $data = require __DIR__ . '/fixtures/wrapped-ticket.php';
        $data->correlativo = uniqid('height-', true);
        return $data;
    }

    private function pdf($data)
    {
        $path = Generate::fromObject($data, 'file', 'wkhtmltopdf', 'test');
        $this->assertFileExists($path, $path);
        $pdf = file_get_contents($path);
        $this->assertStringStartsWith('%PDF-', $pdf);
        return $pdf;
    }

    private function pages($pdf)
    {
        return preg_match_all('~/Type\s*/Page\b~', $pdf);
    }

    private function dimensions($pdf)
    {
        $this->assertSame(1, preg_match('~/MediaBox\s*\[0 0 ([\d.]+) ([\d.]+)\]~', $pdf, $match));
        return [(float) $match[1], (float) $match[2]];
    }

    public function testWrapped42ProductsFitOnOneTicket()
    {
        $data = $this->document();
        $data->correlativo = uniqid('wrapped42-', true);
        $this->assertCount(42, $data->details);
        $pdf = $this->pdf($data);
        $this->assertSame(1, $this->pages($pdf));
        $this->assertEqualsWithDelta(80 * 72 / 25.4, $this->dimensions($pdf)[0], 1);
        $this->assertStringNotContainsString('qillqay.invalid', $pdf);
    }

    public function testHeightTracksRenderedContentNotItemCount()
    {
        $data = $this->document();
        $data->details = [$data->details[0]];
        $short = $this->dimensions($this->pdf($data))[1];
        $data->correlativo = uniqid('long-', true);
        $data->details[0]->descripcion = str_repeat('EXTRA LINE<br>', 25);
        $data->params->user->footer = str_repeat('FOOTER LINE<br>', 15);
        $long = $this->pdf($data);
        $this->assertSame(1, $this->pages($long));
        $this->assertGreaterThan($short + 100, $this->dimensions($long)[1]);
    }

    public function testStandardTicketStillFitsCompleteContent()
    {
        $data = $this->document();
        $data->tipoDoc = '03';
        $data->params->user->header = str_repeat('HEADER<br>', 10);
        $data->params->stringQr = 'TEST QR CONTENT';
        $this->assertSame(1, $this->pages($this->pdf($data)));
    }

    public function testA4KeepsItsPageGeometry()
    {
        $data = $this->document();
        $data->formato = 'a4';
        [$width, $height] = $this->dimensions($this->pdf($data));
        $this->assertEqualsWithDelta(595, $width, 1);
        $this->assertEqualsWithDelta(842, $height, 1);
    }

    public function testExplicitHtmlTicketHeightRemainsUnchanged()
    {
        $path = Generate::fromHtml('<html><body>EXPLICIT HEIGHT</body></html>', 'file', 'ticket', 320, 'wkhtmltopdf', 'test');
        $this->assertFileExists($path);
        [$width, $height] = $this->dimensions(file_get_contents($path));
        $this->assertEqualsWithDelta(80 * 72 / 25.4, $width, 1);
        $this->assertEqualsWithDelta(320 * 72 / 25.4, $height, 1);
    }

    public function testHtmlOutputNeverInvokesPdfRenderer()
    {
        $html = Generate::fromObject($this->document(), 'html', '/nonexistent/renderer');
        $this->assertStringContainsString('END OF TICKET', $html);
        $this->assertStringNotContainsString('qillqay.invalid', $html);
    }

    public function testMeasurementFailureDoesNotReturnAPartialPdf()
    {
        $result = Generate::fromObject($this->document(), 'file', '/bin/false', 'test');
        $this->assertStringContainsString('TicketHeight::measure', $result);
        $this->assertStringNotContainsString('%PDF-', $result);
        $this->assertFileDoesNotExist($result);
    }

    public function testEmptyDetailsProduceOneTicketPage()
    {
        $data = $this->document();
        $data->details = [];
        $pdf = $this->pdf($data);
        $this->assertSame(1, $this->pages($pdf));
        $this->assertStringNotContainsString('qillqay.invalid', $pdf);
    }

    public function testNaturalWrappingAndLongFooterIncreaseHeight()
    {
        $data = $this->document();
        $data->details = [$data->details[0]];
        $shortHeight = $this->dimensions($this->pdf($data))[1];
        $data->correlativo = uniqid('natural-wrap-', true);
        $data->details[0]->descripcion = str_repeat('INDEPENDENT DESCRIPTION WRAP WORDS ', 100);
        $data->params->user->footer = str_repeat('VERIFY FOOTER<br>', 40) . 'FINAL FOOTER SENTINEL';
        $pdf = $this->pdf($data);
        $this->assertSame(1, $this->pages($pdf));
        $this->assertGreaterThan($shortHeight + 100, $this->dimensions($pdf)[1]);
        $this->assertStringNotContainsString('qillqay.invalid', $pdf);
    }

    public function testExplicitShortHtmlHeightKeepsMultiplePages()
    {
        $html = '<html><body>' . str_repeat('EXPLICIT LONG CONTENT<br>', 100)
            . 'FINAL HTML SENTINEL</body></html>';
        $path = Generate::fromHtml($html, 'file', 'ticket', 50, 'wkhtmltopdf', 'test');
        $this->assertFileExists($path);
        $pdf = file_get_contents($path);
        // Exact pagination varies with fonts; explicit paper height must not.
        $this->assertGreaterThan(1, $this->pages($pdf));
        $this->assertEqualsWithDelta(50 * 72 / 25.4, $this->dimensions($pdf)[1], 1);
    }
}
