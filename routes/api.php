<?php
declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use StockReconciliation\Ledger;
use StockReconciliation\Snapshot;

Route::post('/batches/{batch}', function (string $batch, Request $request, Ledger $ledger) {
    if (strtolower(trim(explode(';', $request->header('Content-Type', ''))[0])) !== 'text/csv') {
        return response()->json(['error' => 'Expected text/csv'], 415);
    }
    try {
        $snapshot = Snapshot::parse(stream_get_contents($request->getContent(true), Snapshot::MAX_BYTES + 1));
        $created = $ledger->commit($batch, $snapshot);
    } catch (InvalidArgumentException $error) {
        return response()->json(['error' => $error->getMessage()], 422);
    } catch (DomainException $error) {
        return response()->json(['error' => $error->getMessage()], 409);
    }
    return response()->json($ledger->report($batch), $created ? 201 : 200);
})->where('batch', '[A-Za-z0-9_-]{1,64}');

Route::get('/batches/{batch}', function (string $batch, Ledger $ledger) {
    $report = $ledger->report($batch);
    return $report === null ? response()->json(['error' => 'Batch not found'], 404) : response()->json($report);
})->where('batch', '[A-Za-z0-9_-]{1,64}');
