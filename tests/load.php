<?php
declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use StockReconciliation\Stock\SqlStockRepository;
use StockReconciliation\Stock\StockSnapshot;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$app['config']->set('database.default', 'sqlite');
$app['config']->set('database.connections.sqlite.database', ':memory:');
$app->make(Kernel::class)->call('migrate', ['--force' => true]);
$csv = "sku,expected,counted\n";
for ($i = 0; $i < 500; ++$i) {
    $csv .= "PART-$i,30,".($i % 10 === 0 ? 29 : 30)."\n";
}
$repo = new SqlStockRepository();
$repo->commit('sample', StockSnapshot::parse($csv));
$latencies = [];
for ($i = -10; $i < 200; ++$i) {
    $start = hrtime(true);
    $report = $repo->report('sample');
    $elapsed = (hrtime(true) - $start) / 1e6;
    if ($report['discrepancies'] !== 50 || count($report['rows']) !== 500) {
        throw new RuntimeException('Report mismatch');
    }
    if ($i >= 0) $latencies[] = $elapsed;
}
echo json_encode(['php' => PHP_VERSION, 'samples_ms' => $latencies], JSON_THROW_ON_ERROR);
