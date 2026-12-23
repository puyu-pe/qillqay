<?php

namespace PuyuPe\Qillqay\Tests;

use PHPUnit\Framework\TestCase;
use PuyuPe\Qillqay\Generate;

final class IndependentSummaryContractTest extends TestCase
{
    public static function cases(): array
    {
        $cases = [];
        foreach ([1, 2, 3, 4, 5, 6, 8] as $n) {
            foreach ([null, 0, 1, 2, 99] as $legacy) {
                $cases[] = [$n, $legacy];
            }
        }
        return $cases;
    }

    /** @dataProvider cases */
    public function testPublishedSummaryContract(int $n, ?int $legacy): void
    {
        $data = require __DIR__ . '/fixtures/wrapped-ticket.php';
        $data->detailsHeader = array_fill(0, $n, (object) [
            'title' => 'TOTAL', 'field' => 'total', 'align' => 'right',
        ]);
        $values = ['0.00', '-12.50', '1,011.1200'];
        foreach ($data->detailsSummary as $i => $summary) {
            $summary->value = $values[$i];
            if ($legacy === null) {
                unset($summary->colspan);
            } else {
                $summary->colspan = $legacy;
            }
        }
        $before = hash('sha256', serialize($data));
        $html = Generate::fromObject($data, 'html');
        $this->assertSame($before, hash('sha256', serialize($data)));
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new \DOMXPath($dom);
        $rows = $xpath->query('//tfoot/tr');
        $this->assertCount(3, $rows);
        foreach ($rows as $i => $row) {
            $cells = $xpath->query('./td', $row);
            $this->assertCount(min(3, $n), $cells);
            $width = 0;
            foreach ($cells as $cell) {
                $width += $cell->hasAttribute('colspan') ? (int) $cell->getAttribute('colspan') : 1;
            }
            $this->assertSame($n, $width);
            $this->assertSame(
                $data->detailsSummary[$i]->title . ':',
                trim($xpath->query('.//strong', $row)->item(0)->textContent)
            );
            $last = $cells->item($cells->length - 1);
            $this->assertSame($values[$i], $xpath->query('./span', $last)->item(0)->textContent);
            $this->assertSame('right', $last->getAttribute('align'));
            $this->assertFalse($last->hasAttribute('width'));
        }
    }
}
