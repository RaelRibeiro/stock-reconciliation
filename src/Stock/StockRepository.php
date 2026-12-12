<?php
declare(strict_types=1);

namespace StockReconciliation\Stock;

interface StockRepository
{
    public function commit(string $batch, array $rows): bool;

    public function report(string $batch): ?array;
}
