<?php
declare(strict_types=1);

use Illuminate\Foundation\Application;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(api: __DIR__.'/../routes/api.php', commands: __DIR__.'/../routes/console.php')
    ->withMiddleware()
    ->withExceptions()
    ->create();

return $app->useAppPath(dirname(__DIR__).'/src');
