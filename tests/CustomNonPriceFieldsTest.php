<?php

namespace PuyuPe\Qillqay\Tests;

use PHPUnit\Framework\TestCase;
use PuyuPe\Qillqay\Generate;

class CustomNonPriceFieldsTest extends TestCase
{
    public function testCustomNonPriceFieldTypesArePreserved()
    {
        foreach (['ticket', 'a4'] as $format) {
            $data = require __DIR__ . '/fixtures/wrapped-ticket.php';
            $data->formato = $format;
            $data->details = [$data->details[0]];
            $data->detailsHeader = [];
            $expected = [];
            foreach ([
                ['quantity', '2.5000', 'number', '2.5000'],
                ['amount', '1234.567800', 'currency', '1,234.5678'],
                ['referencePrice', '12.000000', 'text', '12.000000'],
                ['html', '<i>TEXT</i>', 'text', 'TEXT'],
                ['zero', 0, 'number', '0.0000'],
                ['empty', '', 'number', 'EMPTY'],
                ['missing', null, 'number', 'EMPTY'],
                ['flag', false, 'boolean', 'No'],
                ['date', '2026-12-22', 'date', '22/12/2026'],
            ] as [$field, $value, $type, $a4]) {
                $data->details[0]->$field = $value;
                $data->detailsHeader[] = (object) [
                    'field' => $field, 'title' => 'PROBE_' . $field,
                    'type' => $type, 'decimals' => 4, 'null_as' => 'EMPTY',
                ];
                $expected[] = $format === 'a4' ? $a4 : strip_tags((string) $value);
            }
            $before = serialize($data);
            $html = Generate::fromObject($data, 'html', '/nonexistent/renderer');
            $this->assertSame($before, serialize($data));
            $previous = libxml_use_internal_errors(true);
            $dom = new \DOMDocument();
            $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
            $xpath = new \DOMXPath($dom);
            $cells = $xpath->query('//tr[td[normalize-space(.)="12.000000"]]/td');
            $actual = [];
            foreach ($cells as $cell) {
                $actual[] = trim($cell->textContent);
            }
            $this->assertSame($expected, $actual, $format);
            $this->assertCount(1, $cells->item(3)->getElementsByTagName('i'));
        }
    }
}
