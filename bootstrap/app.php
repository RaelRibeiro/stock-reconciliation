<?php
declare(strict_types=1);

use Illuminate\Foundation\Application;
use StockReconciliation\Command\StockCheckCommand;
use StockReconciliation\Stock\SqlStockRepository;
use StockReconciliation\Stock\StockRepository;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(api: __DIR__.'/../routes/api.php')
    ->withCommands([StockCheckCommand::class])
    ->withSingletons([StockRepository::class => SqlStockRepository::class])
    ->withMiddleware()
    ->withExceptions()
    ->create();

return $app->useAppPath(dirname(__DIR__).'/src');
