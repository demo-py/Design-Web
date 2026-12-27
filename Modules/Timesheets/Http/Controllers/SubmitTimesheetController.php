<?php

namespace Modules\Timesheets\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Timesheets\Services\SubmissionService;

final class SubmitTimesheetController
{
    public function __invoke(Request $request, SubmissionService $service, string $company, int $period): JsonResponse
    {
        abort_unless(preg_match('/\A[A-Za-z0-9_.-]{1,64}\z/', $company), 404);
        $data = $request->validate([
            'request_id' => ['required', 'uuid'],
            'entries' => ['required', 'array', 'min:1', 'max:100'],
            'entries.*' => ['required', 'array:id,version,reason'],
            'entries.*.id' => ['required', 'integer', 'distinct', 'min:1'],
            'entries.*.version' => ['required', 'integer', 'min:1'],
            'entries.*.reason' => ['nullable', 'string', 'max:500'],
        ]);
        return response()->json($service->submit((int) $request->user()->id, $company, $period,
            $data['request_id'], $data['entries']));
    }
}
