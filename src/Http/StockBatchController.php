<?php
declare(strict_types=1);

namespace StockReconciliation\Http;

use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use StockReconciliation\Stock\StockRepository;
use StockReconciliation\Stock\StockSnapshot;

final readonly class StockBatchController
{
    public function __construct(private StockRepository $repository) {}

    public function create(string $batch, Request $request): JsonResponse
    {
        if (strtolower(trim(explode(';', $request->header('Content-Type', ''))[0])) !== 'text/csv') {
            return response()->json(['error' => 'Expected text/csv'], 415);
        }
        try {
            $snapshot = StockSnapshot::parse(stream_get_contents($request->getContent(true), StockSnapshot::MAX_BYTES + 1));
            $created = $this->repository->commit($batch, $snapshot);
        } catch (InvalidArgumentException $error) {
            return response()->json(['error' => $error->getMessage()], 422);
        } catch (DomainException $error) {
            return response()->json(['error' => $error->getMessage()], 409);
        }
        return response()->json($this->repository->report($batch), $created ? 201 : 200);

    }

    public function show(string $batch): JsonResponse
    {
        $report = $this->repository->report($batch);
        return $report === null ? response()->json(['error' => 'Batch not found'], 404) : response()->json($report);
    }
}
