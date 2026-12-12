<?php
declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use StockReconciliation\Stock\StockSnapshot;

require __DIR__.'/../vendor/autoload.php';

function verify(bool $passed, string $message): void
{
    if (!$passed) {
        throw new RuntimeException($message);
    }
}

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(ConsoleKernel::class)->bootstrap();
if (getenv('STOCK_TEST_MYSQL') !== '1') {
    $app['config']->set('database.default', 'sqlite');
    $app['config']->set('database.connections.sqlite.database', ':memory:');
}
$app['config']->set('logging.default', 'stderr');
verify($app->make(ConsoleKernel::class)->call('migrate', ['--force' => true]) === 0, 'Migration failed');
$kernel = $app->make(HttpKernel::class);

function callApi(HttpKernel $kernel, string $method, string $batch, string $csv = ''): array
{
    $request = Request::create('/api/batches/'.$batch, $method, server: [
        'HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'text/csv',
    ], content: $csv);
    $response = $kernel->handle($request);
    $kernel->terminate($request, $response);
    return [$response->getStatusCode(), json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR)];
}

$header = "sku,expected,counted\n";
$lines = ["VALVE-02,4,6\n", "FILTER-01,3,2\n"];
[$status, $report] = callApi($kernel, 'POST', 'WAREHOUSE-A', $header.implode($lines));
verify($status === 201, 'New batch failed: '.json_encode($report));
verify($report['discrepancies'] === 2 && $report['rows'][0]['difference'] === -1, 'Incorrect report');
verify(callApi($kernel, 'POST', 'warehouse-a', $header.implode(array_reverse($lines))) === [200, $report], 'Reordered replay changed the report');
verify(callApi($kernel, 'POST', 'warehouse-a', $header."FILTER-01,3,0\n")[0] === 409, 'Changed batch did not conflict');
verify(callApi($kernel, 'POST', 'invalid', $header.implode($lines).$lines[0])[0] === 422, 'Duplicate SKU was accepted');
verify(callApi($kernel, 'GET', 'invalid')[0] === 404, 'Invalid batch was saved');
verify(callApi($kernel, 'GET', 'warehouse-a') === [200, $report], 'Stored report changed');
verify(StockSnapshot::parse("\xEF\xBB\xBF".$header.$lines[0])['VALVE-02']['difference'] === 2, 'UTF-8 BOM failed');
echo "Verified Laravel routes, migration, discrepancy calculation, idempotency and validation.\n";
