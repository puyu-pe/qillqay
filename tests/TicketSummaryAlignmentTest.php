<?php

namespace PuyuPe\Qillqay\Tests;

use DOMDocument;
use DOMXPath;
use PHPUnit\Framework\TestCase;
use PuyuPe\Qillqay\Generate;

class TicketSummaryAlignmentTest extends TestCase
{
    public static function columnCounts()
    {
        return [[1], [2], [3], [5], [6]];
    }

    /** @dataProvider columnCounts */
    public function testSummaryAmountsUseTheLastProductColumn($columnCount)
    {
        $data = require __DIR__ . '/fixtures/wrapped-ticket.php';
        $data->details = [$data->details[0]];
        $data->detailsHeader = array_slice($data->detailsHeader, 0, $columnCount - 1);
        while (count($data->detailsHeader) < $columnCount - 1) {
            $data->detailsHeader[] = (object) ['title' => 'EXTRA', 'field' => 'codProducto'];
        }
        $data->detailsHeader[] = (object) ['title' => 'TOTAL', 'field' => 'total', 'align' => 'right'];
        // Preserve the original reproduction: legacy colspan=2, five columns.
        $html = Generate::fromObject($data, 'html', '/nonexistent/renderer');
        $previous = libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new DOMXPath($dom);
        $rows = $xpath->query('//tfoot/tr');
        $this->assertCount(3, $rows);
        foreach ($rows as $index => $row) {
            $cells = $xpath->query('td', $row);
            $columns = 0;
            foreach ($cells as $cell) {
                $columns += $cell->hasAttribute('colspan') ? (int) $cell->getAttribute('colspan') : 1;
            }
            $this->assertSame($columnCount, $columns);
            $last = $cells->item($cells->length - 1);
            $this->assertSame('right', $last->getAttribute('align'));
            $this->assertFalse($last->hasAttribute('width'));
            $this->assertSame($data->detailsSummary[$index]->value, trim($last->getElementsByTagName('span')->item(0)->textContent));
            $this->assertStringContainsString($data->detailsSummary[$index]->title . ':', $row->textContent);
        }
    }
}
