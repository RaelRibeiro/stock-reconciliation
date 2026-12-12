<?php
declare(strict_types=1);

namespace StockReconciliation\Command;

use Illuminate\Console\Command;
use InvalidArgumentException;
use StockReconciliation\Stock\StockSnapshot;

final class StockCheckCommand extends Command
{
    protected $signature = 'stock:check {file}';

    public function handle(): int
    {
        $file = $this->argument('file');
        if (!is_file($file) || filesize($file) > StockSnapshot::MAX_BYTES) {
            $this->error('Provide an existing CSV file under one megabyte.');
            return 1;
        }
        try {
            $rows = StockSnapshot::parse(file_get_contents($file));
        } catch (InvalidArgumentException $error) {
            $this->error($error->getMessage());
            return 1;
        }
        $this->table(['SKU', 'Expected', 'Counted', 'Difference'], array_values($rows));
        return 0;
    }
}
