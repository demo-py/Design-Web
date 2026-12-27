<?php

namespace Modules\Timesheets\Http\Controllers;

use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Timesheets\Services\SourceBridge;

final class SourceEventController
{
    public function __invoke(Request $request, SourceBridge $bridge, string $source, string $company): JsonResponse
    {
        abort_unless(in_array($source, ['Employees', 'Project', 'Planning'], true)
            && preg_match('/\A[A-Za-z0-9_.-]{1,64}\z/', $company), 404);
        $permission = "sync Timesheets $source $company";
        abort_unless($request->user()->getAllPermissions()->contains(
            fn ($p) => $p->guard_name === 'web' && $p->name === $permission
        ), 403);

        $event = $request->validate([
            'schema_version' => ['required', 'integer'],
            'event_id' => ['required', 'uuid'],
            'company_ref' => ['required', 'string', 'max:64'],
            'source_ref' => ['required', 'string', 'max:64'],
            'source_version' => ['required', 'integer', 'min:1'],
            'occurred_at' => ['required', 'string', 'max:32'],
            'correlation_id' => ['required', 'string', 'max:64'],
            'type' => ['required', 'string', 'max:40'],
            'payload' => ['required', 'array'],
        ]);
        try {
            return response()->json(['status' => $bridge->receive($source, $company, $event)]);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }
    }
}
