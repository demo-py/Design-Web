<?php

namespace Modules\Timesheets\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Modules\Timesheets\Services\BillingReconciliationService;
use RuntimeException;

final class BillingCorrectionController
{
    public function __construct(private BillingReconciliationService $service) {}

    private function respond(callable $operation): JsonResponse
    {
        try {
            return response()->json($operation());
        } catch (QueryException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            $message = $e->getMessage();
            $status = str_contains($message, '403') ? 403 : (str_contains($message, '409') ? 409 : 422);
            return response()->json(['message' => $message], $status);
        }
    }

    public function requestCorrection(Request $request, string $company, int $entry): JsonResponse
    {
        $data = $request->validate([
            'entry_version' => ['required', 'integer', 'min:1'],
            'delta_minutes' => ['required', 'integer', 'between:-720,720', 'not_in:0'],
            'reason' => ['required', 'string', 'max:500'],
            'request_id' => ['required', 'uuid'],
        ]);
        return $this->respond(fn () => $this->service->requestCorrection($company, $entry,
            $data['entry_version'], $request->user()->getKey(), $data['delta_minutes'], $data['reason'], $data['request_id']));
    }

    public function approve(Request $request, string $company, int $correction): JsonResponse
    {
        $data = $request->validate(['version' => ['required', 'integer', 'min:1']]);
        return $this->respond(fn () => $this->service->approveCorrection($company, $correction,
            $request->user()->getKey(), $data['version']));
    }

    public function reject(Request $request, string $company, int $correction): JsonResponse
    {
        $data = $request->validate(['version' => ['required', 'integer', 'min:1'], 'reason' => ['required', 'string', 'max:500']]);
        return $this->respond(fn () => $this->service->rejectCorrection($company, $correction,
            $request->user()->getKey(), $data['version'], $data['reason']));
    }

    public function report(Request $request, string $company, string $project, int $period): JsonResponse
    {
        // The summary contains aggregate minutes only. Private entry notes are never returned.
        return $this->respond(fn () => $this->service->buildPeriodReportSummary($company, $project, $period,
            $request->user()->getKey()));
    }
}
