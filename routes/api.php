<?php
declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use StockReconciliation\Http\StockBatchController;

Route::post('/batches/{batch}', [StockBatchController::class, 'create'])->where('batch', '[A-Za-z0-9_-]{1,64}');
Route::get('/batches/{batch}', [StockBatchController::class, 'show'])->where('batch', '[A-Za-z0-9_-]{1,64}');
