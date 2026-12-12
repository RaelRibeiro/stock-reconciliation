<?php
declare(strict_types=1);

namespace StockReconciliation\Stock;

use InvalidArgumentException;

final class StockSnapshot
{
    public const MAX_BYTES = 1000000;

    public static function parse(string $csv): array
    {
        if (strlen($csv) > self::MAX_BYTES || !mb_check_encoding($csv, 'UTF-8')) {
            throw new InvalidArgumentException('Expected UTF-8 CSV up to one megabyte.');
        }
        if (str_starts_with($csv, "\xEF\xBB\xBF")) {
            $csv = substr($csv, 3);
        }
        $file = fopen('php://memory', 'w+');
        try {
            fwrite($file, $csv);
            rewind($file);
            if (fgetcsv($file, escape: '') !== ['sku', 'expected', 'counted']) {
                throw new InvalidArgumentException('Expected sku,expected,counted header.');
            }
            $rows = [];
            while (($row = fgetcsv($file, escape: '')) !== false) {
                if (count($rows) >= 500 || count($row) !== 3) {
                    throw new InvalidArgumentException('Invalid row or more than 500 entries.');
                }
                [$sku, $expected, $counted] = $row;
                if (!preg_match('/^[A-Z][A-Z0-9_-]{0,63}$/D', $sku ?? '') || isset($rows[$sku])
                    || !preg_match('/^(0|[1-9][0-9]{0,6})$/D', $expected ?? '')
                    || !preg_match('/^(0|[1-9][0-9]{0,6})$/D', $counted ?? '')) {
                    throw new InvalidArgumentException('Invalid or duplicate SKU or count.');
                }
                $rows[$sku] = ['sku' => $sku, 'expected' => (int) $expected, 'counted' => (int) $counted,
                    'difference' => (int) $counted - (int) $expected];
            }
            if (!$rows) {
                throw new InvalidArgumentException('Provide at least one count.');
            }
            ksort($rows, SORT_STRING);
            return $rows;
        } finally {
            fclose($file);
        }
    }
}
