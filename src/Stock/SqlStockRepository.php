<?php
declare(strict_types=1);

namespace StockReconciliation\Stock;

use DomainException;
use Illuminate\Support\Facades\DB;

final class SqlStockRepository implements StockRepository
{
    public function commit(string $batch, array $rows): bool
    {
        $batch = strtolower($batch);
        $fingerprint = hash('sha256', json_encode(array_values($rows), JSON_THROW_ON_ERROR));
        return DB::transaction(function () use ($batch, $rows, $fingerprint): bool {
            $created = DB::table('batches')->insertOrIgnore(['id' => $batch, 'fingerprint' => $fingerprint]);
            if (!$created) {
                $existing = DB::table('batches')->where('id', $batch)->lockForUpdate()->value('fingerprint');
                if ($existing !== $fingerprint) {
                    throw new DomainException('Batch already contains another snapshot.');
                }
                return false;
            }
            $counts = array_map(fn (array $row) => ['batch_id' => $batch] + $row, array_values($rows));
            foreach (array_chunk($counts, 100) as $chunk) {
                DB::table('counts')->insert($chunk);
            }
            return true;
        }, 3);
    }

    public function report(string $batch): ?array
    {
        $batch = strtolower($batch);
        $rows = DB::table('counts')->where('batch_id', $batch)->orderBy('sku')
            ->get(['sku', 'expected', 'counted', 'difference']);
        if ($rows->isEmpty() && !DB::table('batches')->where('id', $batch)->exists()) {
            return null;
        }
        $discrepancies = 0;
        foreach ($rows as $row) {
            if ((int) $row->difference !== 0) {
                ++$discrepancies;
            }
        }
        return ['batch' => $batch, 'discrepancies' => $discrepancies, 'rows' => $rows];
    }
}
