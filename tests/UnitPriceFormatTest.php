<?php

namespace PuyuPe\Qillqay\Tests;

use DOMDocument;
use DOMXPath;
use PHPUnit\Framework\TestCase;
use PuyuPe\Qillqay\Generate;

class UnitPriceFormatTest extends TestCase
{
    public static function prices()
    {
        foreach (['ticket', 'a4'] as $format) {
            foreach (['00', '03'] as $type) {
                foreach ([
                    ['.5', '0.50'],
                    ['12', '12.00'],
                    ['12.000000', '12.00'],
                    ['12.300000', '12.30'],
                    ['12.345600', '12.3456'],
                    ['12.345678901234567890', '12.34567890123456789'],
                    ['1234.567800', $format === 'a4' ? '1,234.5678' : '1234.5678'],
                ] as [$input, $expected]) {
                    yield "$format-$type-$input" => [$format, $type, $input, $expected];
                }
            }
        }
    }

    private function render($format, $type, $price)
    {
        $data = require __DIR__ . '/fixtures/wrapped-ticket.php';
        $data->formato = $format;
        $data->tipoDoc = $type;
        $data->details = [$data->details[0]];
        $data->details[0]->descripcion = '<strong>UNIT PRICE DESCRIPTION</strong>';
        $data->details[0]->cantidad = '2.00';
        $data->details[0]->mtoPrecioUnitario = $price;
        $data->details[0]->total = '987.6500';
        $data->details[0]->referencePrice = '12.000000';
        $data->detailsHeader[3]->type = 'currency';
        $data->detailsHeader[3]->decimals = 6;
        $data->detailsHeader[4]->type = 'currency';
        $data->detailsHeader[4]->decimals = 4;
        $data->detailsHeader[] = (object) [
            'title' => 'REFERENCE', 'field' => 'referencePrice', 'type' => 'text',
        ];
        $html = Generate::fromObject($data, 'html', '/nonexistent/renderer');
        $this->assertStringContainsString('UNIT PRICE DESCRIPTION', $html);
        $previous = libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new DOMXPath($dom);
        $rows = $xpath->query('//tr[td[normalize-space(.)="UNIT PRICE DESCRIPTION"]]');
        $this->assertCount(1, $rows);
        return [$xpath, $rows->item(0)];
    }

    private function unitPrice($xpath, $row, $format, $type)
    {
        if ($format === 'ticket' && $type !== '00') {
            $cells = $xpath->query('following-sibling::tr[1]/td', $row);
            return trim($cells->item(1)->textContent);
        }
        return trim($xpath->query('td', $row)->item(3)->textContent);
    }

    /** @dataProvider prices */
    public function testUnitPricesUseAtLeastTwoSignificantDecimalPlaces($format, $type, $input, $expected)
    {
        [$xpath, $row] = $this->render($format, $type, $input);
        $this->assertSame($expected, $this->unitPrice($xpath, $row, $format, $type));
    }

    public static function routes()
    {
        return [
            ['ticket', '00'], ['ticket', '03'], ['a4', '00'], ['a4', '03'],
        ];
    }

    /** @dataProvider routes */
    public function testOtherColumnsAndTotalsKeepTheirExistingFormatting($format, $type)
    {
        [$xpath, $row] = $this->render($format, $type, '12.345600');
        $cells = $xpath->query('td', $row);
        $quantity = preg_replace('/\s+/', ' ', trim($cells->item(0)->textContent));
        $this->assertSame($format === 'a4' && $type === '03' ? '2.00 NIU' : '2.00', $quantity);
        $this->assertCount(1, $cells->item(2)->getElementsByTagName('strong'));
        if ($type === '00') {
            $this->assertSame('987.6500', trim($cells->item(4)->textContent));
            $this->assertSame('12.000000', trim($cells->item(5)->textContent));
        } else {
            $total = $format === 'ticket'
                ? $xpath->query('following-sibling::tr[1]/td', $row)->item(2)
                : $cells->item(4);
            $this->assertSame('24.69', trim($total->textContent));
        }
    }
}
