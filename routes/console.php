<?php
declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use StockReconciliation\Snapshot;

Artisan::command('stock:check {file}', function (): int {
    $file = $this->argument('file');
    if (!is_file($file) || filesize($file) > Snapshot::MAX_BYTES) {
        $this->error('Provide an existing CSV file under one megabyte.');
        return 1;
    }
    try {
        $rows = Snapshot::parse(file_get_contents($file));
    } catch (InvalidArgumentException $error) {
        $this->error($error->getMessage());
        return 1;
    }
    $this->table(['SKU', 'Expected', 'Counted', 'Difference'], array_values($rows));
    return 0;
});
